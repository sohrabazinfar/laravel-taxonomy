<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Media Collections
    |--------------------------------------------------------------------------
    |
    | The integration registers two Spatie Media Library collections:
    | "images" and "attachments". A featured image is not a collection; it is
    | a logical marker stored on one existing "images" item.
    |
    | - disk:       null uses the Spatie media-library disk, or a disk name.
    | - mime_types: an allowlist enforced by Spatie. An empty list allows any
    |               MIME type.
    |
    */

    'collections' => [

        'images' => [
            'disk' => null,
            'mime_types' => [
                'image/jpeg',
                'image/png',
                'image/gif',
                'image/webp',
                'image/avif',
            ],
        ],

        'attachments' => [
            'disk' => null,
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
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Morph Type
    |--------------------------------------------------------------------------
    |
    | Media rows store the adapter FQCN by default. Set this to a short alias
    | if your application uses a morph map. The provider registers the alias,
    | but an application calling Relation::enforceMorphMap() must include the
    | same alias => TermMediaOwner mapping. Changing the alias after media
    | exists leaves older rows under the previous morph type. Add every
    | previous alias to legacy_morph_aliases so reads and purges still see
    | those older rows.
    |
    */

    'morph_alias' => null,

    /*
    |--------------------------------------------------------------------------
    | Legacy Morph Aliases
    |--------------------------------------------------------------------------
    |
    | Aliases that were previously configured as morph_alias. Media rows
    | written under these values remain readable and purgeable. Aliases that
    | are currently registered in the application morph map and map to the
    | adapter are detected automatically; list removed aliases here.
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
