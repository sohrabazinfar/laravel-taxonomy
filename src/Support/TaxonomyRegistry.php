<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Support;

use Illuminate\Contracts\Config\Repository;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidConfigurationException;
use SohrabAzinfar\Taxonomy\Exceptions\TaxonomyNotFoundException;

final class TaxonomyRegistry
{
    public function __construct(private readonly Repository $config) {}

    public function find(string $identifier): TaxonomyDefinition
    {
        $taxonomies = $this->config->get('taxonomy.taxonomies');

        if (! is_array($taxonomies) || ! array_key_exists($identifier, $taxonomies)) {
            throw TaxonomyNotFoundException::forIdentifier($identifier);
        }

        $definition = $taxonomies[$identifier];

        if (! is_array($definition)) {
            throw InvalidConfigurationException::expected(
                'taxonomy.taxonomies.'.$identifier,
                'an array of taxonomy options',
                $definition,
            );
        }

        $declaredLanguages = $definition['languages'] ?? ['*'];

        if (! is_array($declaredLanguages)) {
            throw InvalidConfigurationException::expected(
                'taxonomy.taxonomies.'.$identifier.'.languages',
                'a list of language codes or ["*"]',
                $declaredLanguages,
            );
        }

        $slug = $definition['slug'] ?? [];

        if (! is_array($slug)) {
            throw InvalidConfigurationException::expected(
                'taxonomy.taxonomies.'.$identifier.'.slug',
                'an array of slug options',
                $slug,
            );
        }

        $unique = $definition['unique'] ?? [];

        if (! is_array($unique)) {
            throw InvalidConfigurationException::expected(
                'taxonomy.taxonomies.'.$identifier.'.unique',
                'an array of uniqueness options',
                $unique,
            );
        }

        $global = $this->globalLanguages();

        $languages = $declaredLanguages === ['*']
            ? $global
            : array_values(array_intersect($global, array_values(array_filter($declaredLanguages, 'is_string'))));

        $deletion = $definition['deletion'] ?? [];

        if (! is_array($deletion)) {
            throw InvalidConfigurationException::expected(
                'taxonomy.taxonomies.'.$identifier.'.deletion',
                'an array of deletion options',
                $deletion,
            );
        }

        $deletionChildren = $deletion['children'] ?? 'restrict';

        if (! is_string($deletionChildren) || ! in_array($deletionChildren, ['restrict', 'cascade', 'promote'], true)) {
            throw InvalidConfigurationException::unexpectedValue(
                'taxonomy.taxonomies.'.$identifier.'.deletion.children',
                ['restrict', 'cascade', 'promote'],
                $deletionChildren,
            );
        }

        $assignment = $definition['assignment'] ?? 'multiple';

        if (! is_string($assignment) || ! in_array($assignment, ['single', 'multiple'], true)) {
            throw InvalidConfigurationException::unexpectedValue(
                'taxonomy.taxonomies.'.$identifier.'.assignment',
                ['single', 'multiple'],
                $assignment,
            );
        }

        $models = $definition['models'] ?? [];

        if (! is_array($models)) {
            throw InvalidConfigurationException::expected(
                'taxonomy.taxonomies.'.$identifier.'.models',
                'a list of model class names',
                $models,
            );
        }

        /** @var list<class-string> $modelClasses */
        $modelClasses = array_values(array_filter($models, 'is_string'));

        return new TaxonomyDefinition(
            identifier: $identifier,
            languages: $languages,
            generatesSlug: (bool) ($slug['generate'] ?? true),
            uniqueName: (bool) ($unique['name'] ?? false),
            uniqueSlug: (bool) ($unique['slug'] ?? true),
            hierarchical: (bool) ($definition['hierarchical'] ?? false),
            deletionChildren: $deletionChildren,
            assignment: $assignment,
            models: $modelClasses,
        );
    }

    public function defaultLanguage(): string
    {
        $language = $this->config->get('taxonomy.default_language');

        if (! is_string($language) || trim($language) === '') {
            throw InvalidConfigurationException::expected(
                'taxonomy.default_language',
                'a non-empty string',
                $language,
            );
        }

        return $language;
    }

    /**
     * @return list<string>
     */
    private function globalLanguages(): array
    {
        $languages = $this->config->get('taxonomy.languages');

        if (! is_array($languages)) {
            throw InvalidConfigurationException::expected(
                'taxonomy.languages',
                'a list of language codes',
                $languages,
            );
        }

        $resolved = [];

        foreach ($languages as $language) {
            if (is_string($language)) {
                $resolved[] = $language;
            }
        }

        return $resolved;
    }
}
