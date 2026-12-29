<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Services;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Validator;
use SohrabAzinfar\Taxonomy\Enums\TermStatus;
use SohrabAzinfar\Taxonomy\Events\StatusChanged;
use SohrabAzinfar\Taxonomy\Events\TermCreated;
use SohrabAzinfar\Taxonomy\Events\TermCreating;
use SohrabAzinfar\Taxonomy\Events\TermUpdated;
use SohrabAzinfar\Taxonomy\Events\TermUpdating;
use SohrabAzinfar\Taxonomy\Exceptions\DuplicateNameException;
use SohrabAzinfar\Taxonomy\Exceptions\DuplicateSlugException;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidLanguageException;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidTermException;
use SohrabAzinfar\Taxonomy\Exceptions\OperationVetoedException;
use SohrabAzinfar\Taxonomy\Exceptions\TermNotFoundException;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Support\SlugGenerator;
use SohrabAzinfar\Taxonomy\Support\TaxonomyCache;
use SohrabAzinfar\Taxonomy\Support\TaxonomyDefinition;
use SohrabAzinfar\Taxonomy\Support\TaxonomyRegistry;

final class TermService
{
    /**
     * @var list<string>
     */
    private const CREATE_FIELDS = [
        'taxonomy',
        'language',
        'parent_id',
        'name',
        'slug',
        'description',
        'meta',
        'status',
        'position',
        'published_at',
        'archived_at',
    ];

    /**
     * @var list<string>
     */
    private const EDITABLE_FIELDS = [
        'name',
        'slug',
        'description',
        'meta',
        'status',
        'position',
        'published_at',
        'archived_at',
    ];

    /**
     * @var list<string>
     */
    private const IMMUTABLE_FIELDS = ['taxonomy', 'language'];

    /**
     * @var list<string>
     */
    private const DEFERRED_FIELDS = ['parent_id'];

    public function __construct(
        private readonly TaxonomyRegistry $registry,
        private readonly SlugGenerator $slugs,
        private readonly TermHierarchyService $hierarchy,
        private readonly Dispatcher $events,
        private readonly TaxonomyCache $cache,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Term
    {
        $this->rejectUnknownFields($attributes, self::CREATE_FIELDS);

        $this->validate($attributes, partial: false);

        /** @var string $taxonomy */
        $taxonomy = $attributes['taxonomy'];

        $definition = $this->registry->find($taxonomy);

        $language = $this->resolveLanguage($definition, $attributes['language'] ?? null);
        $attributes['language'] = $language;

        $name = (string) $attributes['name'];

        $slug = $this->resolveCreateSlug($definition, $taxonomy, $language, $name, $attributes['slug'] ?? null);
        $attributes['slug'] = $slug;

        $nameKey = $definition->uniqueName ? $this->uniquenessKey($taxonomy, $language, $name) : null;
        $slugKey = $definition->uniqueSlug ? $this->uniquenessKey($taxonomy, $language, $slug) : null;

        if ($definition->uniqueName && Term::withTrashed()->where('name_key', $nameKey)->exists()) {
            throw DuplicateNameException::forName($name, $taxonomy, $language);
        }

        $parent = null;
        $parentId = $attributes['parent_id'] ?? null;

        if ($parentId !== null) {
            $this->hierarchy->assertHierarchical($taxonomy);
            $parent = $this->hierarchy->assertParentForCreate($taxonomy, $language, $parentId);
        }

        $attributes['status'] ??= TermStatus::Draft->value;

        if (! array_key_exists('position', $attributes)) {
            $attributes['position'] = $definition->hierarchical
                ? $this->hierarchy->nextPosition($taxonomy, $language, $parent?->getKey())
                : 0;
        }

        $attributes = $this->applyStatusTimestamps($attributes);

        $creating = new TermCreating($attributes);
        $this->events->dispatch($creating);

        if ($creating->isCancelled()) {
            throw OperationVetoedException::forOperation('create');
        }

        unset($attributes['parent_id']);

        $term = new Term;
        $term->fill($attributes);
        $term->parent_id = $parent?->getKey();
        $term->name_key = $nameKey;
        $term->slug_key = $slugKey;
        $term->save();

        $this->cache->invalidate($term->taxonomy, $term->language);

        $this->events->dispatch(new TermCreated($term));

        return $term;
    }

    public function find(int|string $id): ?Term
    {
        return Term::query()->find($id);
    }

    public function findOrFail(int|string $id): Term
    {
        $term = $this->find($id);

        if ($term === null) {
            throw TermNotFoundException::forIdentifier($id);
        }

        return $term;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Term $term, array $attributes): Term
    {
        $keys = $this->stringKeys($attributes);

        $immutable = array_values(array_intersect($keys, self::IMMUTABLE_FIELDS));

        if ($immutable !== []) {
            throw InvalidTermException::immutableFields($immutable);
        }

        $this->rejectDeferredFields($attributes);
        $this->rejectUnknownFields($attributes, self::EDITABLE_FIELDS);

        $this->validate($attributes, partial: true);

        $definition = $this->registry->find($term->taxonomy);

        $taxonomy = $term->taxonomy;
        $language = $term->language;

        $nameChanged = array_key_exists('name', $attributes);
        $slugSupplied = array_key_exists('slug', $attributes);

        $name = $nameChanged ? (string) $attributes['name'] : $term->name;
        $slug = $slugSupplied ? $this->slugs->normalizeManual((string) $attributes['slug'], $language) : $term->slug;

        if ($slugSupplied) {
            $this->assertValidSlug($slug);
            $attributes['slug'] = $slug;

            if ($definition->uniqueSlug && $this->slugExists($taxonomy, $language, $slug, $term->getKey())) {
                throw DuplicateSlugException::forSlug($slug, $taxonomy, $language);
            }
        }

        if ($nameChanged && $definition->uniqueName && $this->nameExists($taxonomy, $language, $name, $term->getKey())) {
            throw DuplicateNameException::forName($name, $taxonomy, $language);
        }

        $previousStatus = $term->status;
        $newStatus = $previousStatus;
        $statusChanged = false;

        if (array_key_exists('status', $attributes)) {
            $attributes = $this->applyStatusTimestamps($attributes, $term);

            $resolved = $this->resolveStatus($attributes['status'] ?? null);

            if ($resolved !== null) {
                $newStatus = $resolved;
                $statusChanged = $resolved !== $previousStatus;
            }
        }

        $updating = new TermUpdating($term, $attributes);
        $this->events->dispatch($updating);

        if ($updating->isCancelled()) {
            throw OperationVetoedException::forOperation('update', $term->getKey());
        }

        $term->fill($attributes);

        if ($nameChanged) {
            $term->name_key = $definition->uniqueName ? $this->uniquenessKey($taxonomy, $language, $name) : null;
        }

        if ($slugSupplied) {
            $term->slug_key = $definition->uniqueSlug ? $this->uniquenessKey($taxonomy, $language, $slug) : null;
        }

        $term->save();

        $this->cache->invalidate($term->taxonomy, $term->language);

        $this->events->dispatch(new TermUpdated($term, $attributes));

        if ($statusChanged) {
            $this->events->dispatch(new StatusChanged($term, $previousStatus, $newStatus));
        }

        return $term;
    }

    /**
     * Apply the documented status/timestamp rules.
     *
     * Explicit timestamps always win; otherwise published Terms get a
     * publication timestamp and clear the archive timestamp, and archived
     * Terms get an archive timestamp while keeping publication data.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function applyStatusTimestamps(array $attributes, ?Term $existing = null): array
    {
        $resolved = $this->resolveStatus($attributes['status'] ?? null);

        if ($resolved === TermStatus::Published) {
            if (! array_key_exists('published_at', $attributes)) {
                $attributes['published_at'] = $existing->published_at ?? now();
            }

            if (! array_key_exists('archived_at', $attributes)) {
                $attributes['archived_at'] = null;
            }

            return $attributes;
        }

        if ($resolved === TermStatus::Archived && ! array_key_exists('archived_at', $attributes)) {
            $attributes['archived_at'] = $existing->archived_at ?? now();
        }

        return $attributes;
    }

    private function resolveStatus(mixed $status): ?TermStatus
    {
        if ($status instanceof TermStatus) {
            return $status;
        }

        return is_string($status) ? TermStatus::tryFrom($status) : null;
    }

    private function resolveLanguage(TaxonomyDefinition $definition, mixed $supplied): string
    {
        if ($supplied === null) {
            $default = $this->registry->defaultLanguage();

            if (! $definition->allowsLanguage($default)) {
                throw InvalidLanguageException::defaultNotAllowed($default, $definition->identifier, $definition->languages);
            }

            return $default;
        }

        $language = (string) $supplied;

        if (! $definition->allowsLanguage($language)) {
            throw InvalidLanguageException::notAllowed($language, $definition->identifier, $definition->languages);
        }

        return $language;
    }

    private function resolveCreateSlug(
        TaxonomyDefinition $definition,
        string $taxonomy,
        string $language,
        string $name,
        mixed $supplied,
    ): string {
        if ($supplied !== null) {
            $slug = $this->slugs->normalizeManual((string) $supplied, $language);

            $this->assertValidSlug($slug);

            if ($definition->uniqueSlug && $this->slugExists($taxonomy, $language, $slug)) {
                throw DuplicateSlugException::forSlug($slug, $taxonomy, $language);
            }

            return $slug;
        }

        if (! $definition->generatesSlug) {
            throw InvalidTermException::withErrors([
                'slug' => ['A slug is required because automatic slug generation is disabled.'],
            ]);
        }

        $base = $this->slugs->fromName($name, $language);

        if ($base === '') {
            throw InvalidTermException::withErrors([
                'slug' => ['Unable to generate a slug from the term name.'],
            ]);
        }

        if (! $definition->uniqueSlug) {
            return $base;
        }

        $candidate = $base;
        $suffix = 1;

        while ($this->slugExists($taxonomy, $language, $candidate)) {
            $suffix++;
            $candidate = $this->slugs->withSuffix($base, $suffix);
        }

        return $candidate;
    }

    private function assertValidSlug(string $slug): void
    {
        if (! $this->slugs->isValidManual($slug)) {
            throw InvalidTermException::withErrors([
                'slug' => ['The slug may only contain lowercase letters, numbers, and single hyphens.'],
            ]);
        }
    }

    private function slugExists(string $taxonomy, string $language, string $slug, int|string|null $exceptId = null): bool
    {
        $query = Term::withTrashed()->where('slug_key', $this->uniquenessKey($taxonomy, $language, $slug));

        if ($exceptId !== null) {
            $query->whereKeyNot($exceptId);
        }

        return $query->exists();
    }

    private function nameExists(string $taxonomy, string $language, string $name, int|string|null $exceptId = null): bool
    {
        $query = Term::withTrashed()->where('name_key', $this->uniquenessKey($taxonomy, $language, $name));

        if ($exceptId !== null) {
            $query->whereKeyNot($exceptId);
        }

        return $query->exists();
    }

    private function uniquenessKey(string $taxonomy, string $language, string $value): string
    {
        $normalize = static fn (string $part): string => mb_strtolower(trim($part), 'UTF-8');

        return hash('sha256', implode("\0", [
            $normalize($taxonomy),
            $normalize($language),
            $normalize($value),
        ]));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function rejectDeferredFields(array $attributes): void
    {
        $deferred = array_values(array_intersect($this->stringKeys($attributes), self::DEFERRED_FIELDS));

        if ($deferred !== []) {
            throw InvalidTermException::unsupportedFields($deferred);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $allowed
     */
    private function rejectUnknownFields(array $attributes, array $allowed): void
    {
        $unknown = array_values(array_diff($this->stringKeys($attributes), $allowed));

        if ($unknown !== []) {
            throw InvalidTermException::unknownFields($unknown);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function validate(array $attributes, bool $partial): void
    {
        $rules = [
            'taxonomy' => ['required', 'string'],
            'language' => ['nullable', 'string'],
            'parent_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'meta' => ['nullable', 'array'],
            'status' => ['string', 'in:'.implode(',', TermStatus::values())],
            'position' => ['integer', 'min:0'],
            'published_at' => ['nullable', 'date'],
            'archived_at' => ['nullable', 'date'],
        ];

        if ($partial) {
            $rules = array_intersect_key($rules, $attributes);
        }

        $validator = Validator::make($attributes, $rules);

        if ($validator->fails()) {
            /** @var array<string, list<string>> $errors */
            $errors = $validator->errors()->toArray();

            throw InvalidTermException::withErrors($errors);
        }
    }

    /**
     * @param  array<array-key, mixed>  $attributes
     * @return list<string>
     */
    private function stringKeys(array $attributes): array
    {
        return array_map(static fn (int|string $key): string => (string) $key, array_keys($attributes));
    }
}
