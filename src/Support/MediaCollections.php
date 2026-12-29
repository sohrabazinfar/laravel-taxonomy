<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Support;

final class MediaCollections
{
    public const IMAGES = 'images';

    public const ATTACHMENTS = 'attachments';

    /**
     * Custom property used as the featured-image marker on an existing image.
     */
    public const FEATURED_PROPERTY = 'featured';

    /**
     * Internal marker used to identify the single media row created by an add
     * attempt when that attempt fails and must be compensated.
     */
    public const ATTEMPT_PROPERTY = 'taxonomy_media_attempt';

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        $configured = config('taxonomy-media.collections', []);

        if (! is_array($configured)) {
            return [];
        }

        $definitions = [];

        foreach ($configured as $name => $definition) {
            if (! is_string($name) || trim($name) === '') {
                continue;
            }

            $definitions[$name] = is_array($definition) ? $definition : [];
        }

        return $definitions;
    }

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return array_keys(self::definitions());
    }

    public static function isConfigured(string $name): bool
    {
        return array_key_exists($name, self::definitions());
    }

    /**
     * @param  array<string, mixed>  $definition
     * @return list<string>
     */
    public static function mimeTypes(array $definition): array
    {
        return array_values(array_filter(
            (array) ($definition['mime_types'] ?? []),
            static fn (mixed $mimeType): bool => is_string($mimeType) && $mimeType !== '',
        ));
    }

    /**
     * @param  array<string, mixed>  $definition
     * @return array<string, array<string, mixed>>
     */
    public static function conversions(array $definition): array
    {
        $configured = $definition['conversions'] ?? [];

        if (! is_array($configured)) {
            return [];
        }

        $conversions = [];

        foreach ($configured as $name => $options) {
            if (! is_string($name) || trim($name) === '') {
                continue;
            }

            $conversions[$name] = is_array($options) ? $options : [];
        }

        return $conversions;
    }
}
