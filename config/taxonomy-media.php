<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Media Collections
    |--------------------------------------------------------------------------
    |
    | Every entry registers a Spatie Media Library collection on the Term
    | model. The "images" and "attachments" collections back the shipped
    | addImage() and addAttachment() service helpers; additional collections
    | can be used through the native Term media API or addMedia().
    |
    | - disk:              null uses the Spatie media-library disk, or a disk name.
    | - conversions_disk:  null stores conversions with the original media.
    | - mime_types:        an allowlist enforced by Spatie. An empty list allows
    |                      any MIME type.
    | - responsive_images: generate responsive images for the collection.
    | - conversions:       named conversions generated for files in the
    |                      collection. Each conversion accepts width, height,
    |                      fit, crop_position, format, quality, non_queued,
    |                      keep_original_format, and responsive_images.
    |                      Dimensions, fit modes, and crops are application
    |                      configuration and are never hardcoded by the package.
    |
    |                      fit is an optional Spatie Image fit mode: contain,
    |                      max, fill, fill-max, stretch, or crop. It requires
    |                      positive width and height values. Omit fit to keep
    |                      the legacy width/height behavior without cropping.
    |                      crop_position is optional with fit "crop" and uses
    |                      Spatie CropPosition values: topLeft, top, topRight,
    |                      left, center, right, bottomLeft, bottom,
    |                      bottomRight.
    |
    |                      Example conversion:
    |                      'card' => [
    |                          'width' => 640,
    |                          'height' => 360,
    |                          'fit' => 'crop',
    |                          'crop_position' => 'center',
    |                          'quality' => 90,
    |                      ],
    |
    */

    'collections' => [

        'images' => [
            'disk' => null,
            'conversions_disk' => null,
            'mime_types' => [
                'image/jpeg',
                'image/png',
                'image/gif',
                'image/webp',
                'image/avif',
            ],
            'responsive_images' => false,
            'conversions' => [],
        ],

        'attachments' => [
            'disk' => null,
            'conversions_disk' => null,
            'mime_types' => [
                'application/pdf',
                'text/plain',
                'text/csv',
                'application/zip',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ],
            'responsive_images' => false,
            'conversions' => [],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Morph Type
    |--------------------------------------------------------------------------
    |
    | Media rows store the Term FQCN by default. Set this to a short alias if
    | your application uses a morph map. The provider registers the alias,
    | but an application calling Relation::enforceMorphMap() must include the
    | same alias => Term mapping. Changing the alias after media exists leaves
    | older rows under the previous morph type. Add every previous alias to
    | legacy_morph_aliases so reads and purges still see those older rows.
    |
    */

    'morph_alias' => null,

    /*
    |--------------------------------------------------------------------------
    | Legacy Morph Aliases
    |--------------------------------------------------------------------------
    |
    | Aliases or morph types that were previously stored in media rows. Rows
    | written under these values remain readable and purgeable. Aliases that
    | are currently registered in the application morph map and map to Term
    | are detected automatically; list removed aliases or legacy morph types
    | here.
    |
    */

    'legacy_morph_aliases' => [],

    /*
    |--------------------------------------------------------------------------
    | Cleanup Logging
    |--------------------------------------------------------------------------
    |
    | Post-commit media cleanup runs after a Term has already been deleted.
    | Failures there cannot roll the deletion back, so they are reported to
    | the configured log channel instead of being thrown. Null uses the
    | application's default channel.
    |
    */

    'cleanup' => [
        'log_channel' => null,
    ],

];
