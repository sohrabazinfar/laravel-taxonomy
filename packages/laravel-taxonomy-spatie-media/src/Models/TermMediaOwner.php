<?php

declare(strict_types=1);

namespace SohrabAzinfar\TaxonomyMedia\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use LogicException;
use SohrabAzinfar\Taxonomy\Exceptions\TermNotFoundException;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\TaxonomyMedia\Support\MediaCollections;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Adapter that lets Spatie Media Library attach media to core Terms without
 * modifying the final, core-owned Term model.
 *
 * Media rows reference this adapter class as their morph type and the Term
 * primary key as their model id. Spatie resolves media owners through
 * `$media->model` and calls HasMedia methods on them, so the stored morph
 * type must be a HasMedia implementation; the core Term class cannot be
 * changed. This adapter is that implementation.
 *
 * The adapter maps the `terms` table, so it is deliberately read-only: it is
 * a handle for Spatie, not a second way to manage Terms. Mutating it would
 * bypass core validation, policies, and events. Use the core services for
 * Term changes and TermMediaService for media changes.
 */
final class TermMediaOwner extends Model implements HasMedia
{
    use InteractsWithMedia;

    private const READ_ONLY_MESSAGE = 'TermMediaOwner is a read-only media adapter over the terms table. Use the core taxonomy services to change a Term.';

    /**
     * @var string
     */
    protected $table = 'terms';

    /**
     * @var list<string>
     */
    protected $guarded = [];

    /**
     * @var bool
     */
    public $timestamps = false;

    public static function forTerm(Term $term): self
    {
        $owner = self::query()->whereKey($term->getKey())->first();

        if (! $owner instanceof self) {
            throw TermNotFoundException::forIdentifier($term->getKey());
        }

        return $owner;
    }

    /**
     * Throw before Eloquent fires the `deleting` event. Spatie's
     * InteractsWithMedia registers a `deleting` listener that calls
     * deleteAllMedia(), so relying on performDeleteOnModel() would delete the
     * Term's media rows and files before the read-only guard runs.
     *
     * @return never
     */
    public function delete()
    {
        throw new LogicException(self::READ_ONLY_MESSAGE);
    }

    /**
     * @param  array<string, mixed>  $options
     * @return never
     */
    public function save(array $options = [])
    {
        throw new LogicException(self::READ_ONLY_MESSAGE);
    }

    /**
     * @param  \Illuminate\Database\Query\Builder  $query
     */
    public function newEloquentBuilder($query): ReadOnlyTermBuilder
    {
        return new ReadOnlyTermBuilder($query);
    }

    /**
     * A configured alias lets applications store a short morph type instead of
     * the adapter FQCN. The provider registers it in the morph map. If the
     * alias is not registered (for example an application calls
     * enforceMorphMap() without it), the adapter falls back to its FQCN, which
     * Spatie resolves directly, so media operations keep working.
     */
    public function getMorphClass(): string
    {
        $alias = config('taxonomy-media.morph_alias');

        if (is_string($alias) && $alias !== '' && Relation::getMorphedModel($alias) === self::class) {
            return $alias;
        }

        return self::class;
    }

    public function registerMediaCollections(): void
    {
        $this->registerCollection(MediaCollections::IMAGES);
        $this->registerCollection(MediaCollections::ATTACHMENTS);
    }

    protected function performInsert(Builder $query)
    {
        throw new LogicException(self::READ_ONLY_MESSAGE);
    }

    protected function performUpdate(Builder $query)
    {
        throw new LogicException(self::READ_ONLY_MESSAGE);
    }

    protected function performDeleteOnModel()
    {
        throw new LogicException(self::READ_ONLY_MESSAGE);
    }

    private function registerCollection(string $name): void
    {
        /** @var array<string, mixed> $config */
        $config = (array) config('taxonomy-media.collections.'.$name, []);

        /** @var list<string> $mimeTypes */
        $mimeTypes = array_values(array_filter(
            (array) ($config['mime_types'] ?? []),
            static fn (mixed $mimeType): bool => is_string($mimeType),
        ));

        $collection = $this->addMediaCollection($name)->acceptsMimeTypes($mimeTypes);

        $disk = $config['disk'] ?? null;

        if (is_string($disk) && $disk !== '') {
            $collection->useDisk($disk);
        }
    }
}
