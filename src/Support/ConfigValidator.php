<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Support;

use SohrabAzinfar\Taxonomy\Exceptions\InvalidConfigurationException;

final class ConfigValidator
{
    /**
     * @var list<string>
     */
    private const TOP_LEVEL_KEYS = ['default_language', 'languages', 'taxonomies', 'cache'];

    /**
     * @var list<string>
     */
    private const TAXONOMY_KEYS = ['hierarchical', 'assignment', 'models', 'languages', 'slug', 'unique', 'deletion'];

    /**
     * @var list<string>
     */
    private const ASSIGNMENT_MODES = ['single', 'multiple'];

    /**
     * @var list<string>
     */
    private const DELETION_POLICIES = ['restrict', 'cascade', 'promote'];

    public static function validate(mixed $config): void
    {
        if (! is_array($config)) {
            throw InvalidConfigurationException::expected('taxonomy', 'an array', $config);
        }

        self::rejectUnknownKeys($config, self::TOP_LEVEL_KEYS, 'taxonomy');

        $languages = self::validateLanguages($config['languages'] ?? null);

        if ($languages === []) {
            throw InvalidConfigurationException::expected('taxonomy.languages', 'a non-empty list of language codes', $languages);
        }

        $duplicates = array_diff_assoc($languages, array_unique($languages));

        if ($duplicates !== []) {
            throw new InvalidConfigurationException(sprintf(
                'Invalid taxonomy configuration at [taxonomy.languages]: duplicate language code(s) [%s].',
                implode(', ', $duplicates),
            ));
        }

        $defaultLanguage = $config['default_language'] ?? null;

        if (! is_string($defaultLanguage) || trim($defaultLanguage) === '') {
            throw InvalidConfigurationException::expected('taxonomy.default_language', 'a non-empty string', $defaultLanguage);
        }

        if (! in_array($defaultLanguage, $languages, true)) {
            throw new InvalidConfigurationException(sprintf(
                'Invalid taxonomy configuration at [taxonomy.default_language]: [%s] is not one of the configured languages [%s].',
                $defaultLanguage,
                implode(', ', $languages),
            ));
        }

        $taxonomies = $config['taxonomies'] ?? [];

        if (! is_array($taxonomies)) {
            throw InvalidConfigurationException::expected('taxonomy.taxonomies', 'an array keyed by taxonomy identifier', $taxonomies);
        }

        foreach ($taxonomies as $identifier => $definition) {
            if (! is_string($identifier) || trim($identifier) === '') {
                throw InvalidConfigurationException::expected('taxonomy.taxonomies', 'non-empty string identifiers', $identifier);
            }

            self::validateTaxonomy($identifier, $definition, $languages);
        }

        self::validateCache($config['cache'] ?? []);
    }

    /**
     * @return list<string>
     */
    private static function validateLanguages(mixed $value): array
    {
        if (! is_array($value) || ! array_is_list($value)) {
            throw InvalidConfigurationException::expected('taxonomy.languages', 'a list of language codes', $value);
        }

        foreach ($value as $language) {
            if (! is_string($language) || trim($language) === '') {
                throw InvalidConfigurationException::expected('taxonomy.languages', 'a list of non-empty language code strings', $language);
            }
        }

        return $value;
    }

    /**
     * @param  list<string>  $languages
     */
    private static function validateTaxonomy(string $identifier, mixed $definition, array $languages): void
    {
        $base = 'taxonomy.taxonomies.'.$identifier;

        if (! is_array($definition)) {
            throw InvalidConfigurationException::expected($base, 'an array of taxonomy options', $definition);
        }

        self::rejectUnknownKeys($definition, self::TAXONOMY_KEYS, $base);

        if (array_key_exists('hierarchical', $definition) && ! is_bool($definition['hierarchical'])) {
            throw InvalidConfigurationException::expected($base.'.hierarchical', 'a boolean', $definition['hierarchical']);
        }

        if (array_key_exists('assignment', $definition)) {
            $assignment = $definition['assignment'];

            if (! is_string($assignment) || ! in_array($assignment, self::ASSIGNMENT_MODES, true)) {
                throw InvalidConfigurationException::unexpectedValue($base.'.assignment', self::ASSIGNMENT_MODES, $assignment);
            }
        }

        if (array_key_exists('models', $definition)) {
            self::validateStringList($definition['models'], $base.'.models', 'a list of model class names');
        }

        if (array_key_exists('languages', $definition)) {
            self::validateTaxonomyLanguages($definition['languages'], $base.'.languages', $languages);
        }

        if (array_key_exists('slug', $definition)) {
            $slug = $definition['slug'];

            if (! is_array($slug)) {
                throw InvalidConfigurationException::expected($base.'.slug', 'an array of slug options', $slug);
            }

            self::rejectUnknownKeys($slug, ['generate'], $base.'.slug');

            if (array_key_exists('generate', $slug) && ! is_bool($slug['generate'])) {
                throw InvalidConfigurationException::expected($base.'.slug.generate', 'a boolean', $slug['generate']);
            }
        }

        if (array_key_exists('unique', $definition)) {
            $unique = $definition['unique'];

            if (! is_array($unique)) {
                throw InvalidConfigurationException::expected($base.'.unique', 'an array of uniqueness options', $unique);
            }

            self::rejectUnknownKeys($unique, ['name', 'slug'], $base.'.unique');

            foreach (['name', 'slug'] as $key) {
                if (array_key_exists($key, $unique) && ! is_bool($unique[$key])) {
                    throw InvalidConfigurationException::expected($base.'.unique.'.$key, 'a boolean', $unique[$key]);
                }
            }
        }

        if (array_key_exists('deletion', $definition)) {
            $deletion = $definition['deletion'];

            if (! is_array($deletion)) {
                throw InvalidConfigurationException::expected($base.'.deletion', 'an array of deletion options', $deletion);
            }

            self::rejectUnknownKeys($deletion, ['children'], $base.'.deletion');

            if (array_key_exists('children', $deletion)) {
                $policy = $deletion['children'];

                if (! is_string($policy) || ! in_array($policy, self::DELETION_POLICIES, true)) {
                    throw InvalidConfigurationException::unexpectedValue($base.'.deletion.children', self::DELETION_POLICIES, $policy);
                }
            }
        }
    }

    /**
     * @param  list<string>  $languages
     */
    private static function validateTaxonomyLanguages(mixed $value, string $path, array $languages): void
    {
        if (! is_array($value) || ! array_is_list($value) || $value === []) {
            throw InvalidConfigurationException::expected($path, 'a non-empty list of language codes or ["*"]', $value);
        }

        foreach ($value as $language) {
            if (! is_string($language) || trim($language) === '') {
                throw InvalidConfigurationException::expected($path, 'a non-empty list of language code strings', $language);
            }
        }

        if (in_array('*', $value, true) && $value !== ['*']) {
            throw new InvalidConfigurationException(sprintf(
                'Invalid taxonomy configuration at [%s]: the wildcard "*" cannot be combined with explicit language codes.',
                $path,
            ));
        }

        foreach ($value as $language) {
            if ($language !== '*' && ! in_array($language, $languages, true)) {
                throw new InvalidConfigurationException(sprintf(
                    'Invalid taxonomy configuration at [%s]: language [%s] is not configured in [taxonomy.languages].',
                    $path,
                    $language,
                ));
            }
        }
    }

    private static function validateCache(mixed $cache): void
    {
        if (! is_array($cache)) {
            throw InvalidConfigurationException::expected('taxonomy.cache', 'an array of cache options', $cache);
        }

        self::rejectUnknownKeys($cache, ['enabled', 'ttl'], 'taxonomy.cache');

        if (array_key_exists('enabled', $cache) && ! is_bool($cache['enabled'])) {
            throw InvalidConfigurationException::expected('taxonomy.cache.enabled', 'a boolean', $cache['enabled']);
        }

        if (array_key_exists('ttl', $cache)) {
            $ttl = $cache['ttl'];

            if (! is_int($ttl) || $ttl < 0) {
                throw InvalidConfigurationException::expected('taxonomy.cache.ttl', 'a non-negative integer', $ttl);
            }
        }
    }

    private static function validateStringList(mixed $value, string $path, string $expected): void
    {
        if (! is_array($value) || ! array_is_list($value)) {
            throw InvalidConfigurationException::expected($path, $expected, $value);
        }

        foreach ($value as $item) {
            if (! is_string($item) || trim($item) === '') {
                throw InvalidConfigurationException::expected($path, 'a list of non-empty strings', $item);
            }
        }
    }

    /**
     * @param  array<array-key, mixed>  $config
     * @param  list<string>  $allowed
     */
    private static function rejectUnknownKeys(array $config, array $allowed, string $path): void
    {
        $unknown = array_diff(array_keys($config), $allowed);

        if ($unknown !== []) {
            throw new InvalidConfigurationException(sprintf(
                'Invalid taxonomy configuration at [%s]: unknown key(s) [%s]. Allowed keys: [%s].',
                $path,
                implode(', ', $unknown),
                implode(', ', $allowed),
            ));
        }
    }
}
