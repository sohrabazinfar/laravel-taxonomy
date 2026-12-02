<?php

declare(strict_types=1);

namespace SohrabAzinfar\TaxonomyMedia\Support;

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
     * @return list<string>
     */
    public static function all(): array
    {
        return [self::IMAGES, self::ATTACHMENTS];
    }
}
