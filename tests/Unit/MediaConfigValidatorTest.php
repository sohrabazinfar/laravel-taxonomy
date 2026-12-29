<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Exceptions\InvalidConfigurationException;
use SohrabAzinfar\Taxonomy\Support\ConfigValidator;
use Spatie\Image\Enums\CropPosition;
use Spatie\Image\Enums\Fit;

/**
 * @return array<string, mixed>
 */
function validMediaConfig(): array
{
    return [
        'collections' => [
            'images' => [
                'disk' => null,
                'conversions_disk' => null,
                'mime_types' => ['image/jpeg', 'image/png'],
                'responsive_images' => false,
                'conversions' => [
                    'card' => [
                        'width' => 640,
                        'height' => 360,
                        'fit' => 'crop',
                        'quality' => 90,
                    ],
                ],
            ],
        ],
        'morph_alias' => null,
        'legacy_morph_aliases' => [],
        'cleanup' => ['log_channel' => null],
    ];
}

it('accepts the shipped media configuration', function () {
    ConfigValidator::validateMedia(require __DIR__.'/../../config/taxonomy-media.php');

    expect(true)->toBeTrue();
});

it('accepts all Spatie fit modes', function (string $fit) {
    $config = validMediaConfig();
    $config['collections']['images']['conversions']['card']['fit'] = $fit;

    ConfigValidator::validateMedia($config);

    expect(true)->toBeTrue();
})->with(array_map(static fn (Fit $fit): string => $fit->value, Fit::cases()));

it('accepts all Spatie crop positions with crop fit', function (string $position) {
    $config = validMediaConfig();
    $config['collections']['images']['conversions']['card']['crop_position'] = $position;

    ConfigValidator::validateMedia($config);

    expect(true)->toBeTrue();
})->with(array_map(static fn (CropPosition $position): string => $position->value, CropPosition::cases()));

it('accepts legacy conversions without fit', function () {
    ConfigValidator::validateMedia([
        'collections' => [
            'images' => [
                'conversions' => [
                    'legacy' => [
                        'width' => 640,
                        'height' => 360,
                        'quality' => 80,
                    ],
                ],
            ],
        ],
    ]);

    expect(true)->toBeTrue();
});

it('rejects a non-array media configuration', function () {
    ConfigValidator::validateMedia('invalid');
})->throws(InvalidConfigurationException::class, 'expected an array');

it('rejects unknown media top level keys', function () {
    ConfigValidator::validateMedia([...validMediaConfig(), 'unknown' => true]);
})->throws(InvalidConfigurationException::class, 'unknown key(s) [unknown]');

it('rejects unknown media collection keys', function () {
    $config = validMediaConfig();
    $config['collections']['images']['unknown'] = true;

    ConfigValidator::validateMedia($config);
})->throws(InvalidConfigurationException::class, 'unknown key(s) [unknown]');

it('rejects unknown conversion keys', function () {
    $config = validMediaConfig();
    $config['collections']['images']['conversions']['card']['fitt'] = 'crop';

    ConfigValidator::validateMedia($config);
})->throws(InvalidConfigurationException::class, 'unknown key(s) [fitt]');

it('rejects an unsupported fit mode', function () {
    $config = validMediaConfig();
    $config['collections']['images']['conversions']['card']['fit'] = 'zoom';

    ConfigValidator::validateMedia($config);
})->throws(InvalidConfigurationException::class, 'expected one of [contain, max, fill, stretch, crop, fill-max], got "zoom"');

it('rejects an unsupported crop position', function () {
    $config = validMediaConfig();
    $config['collections']['images']['conversions']['card']['crop_position'] = 'middle';

    ConfigValidator::validateMedia($config);
})->throws(InvalidConfigurationException::class, 'expected one of [topLeft, top, topRight, left, center, right, bottomLeft, bottom, bottomRight], got "middle"');

it('rejects crop position without crop fit', function () {
    $config = validMediaConfig();
    $config['collections']['images']['conversions']['card']['fit'] = 'contain';
    $config['collections']['images']['conversions']['card']['crop_position'] = 'center';

    ConfigValidator::validateMedia($config);
})->throws(InvalidConfigurationException::class, '[crop_position] requires [fit] to be "crop"');

it('rejects crop position when fit is omitted', function () {
    $config = validMediaConfig();
    unset($config['collections']['images']['conversions']['card']['fit']);
    $config['collections']['images']['conversions']['card']['crop_position'] = 'center';

    ConfigValidator::validateMedia($config);
})->throws(InvalidConfigurationException::class, '[crop_position] requires [fit] to be "crop"');

it('rejects fit without both width and height', function () {
    $config = validMediaConfig();
    unset($config['collections']['images']['conversions']['card']['height']);

    ConfigValidator::validateMedia($config);
})->throws(InvalidConfigurationException::class, '[fit] requires positive integer [width] and [height] values');

it('rejects non-positive conversion dimensions', function () {
    $config = validMediaConfig();
    $config['collections']['images']['conversions']['card']['width'] = 0;

    ConfigValidator::validateMedia($config);
})->throws(InvalidConfigurationException::class, 'null or a positive integer');

it('rejects invalid conversion quality', function () {
    $config = validMediaConfig();
    $config['collections']['images']['conversions']['card']['quality'] = 101;

    ConfigValidator::validateMedia($config);
})->throws(InvalidConfigurationException::class, 'integer between 1 and 100');

it('rejects non-boolean conversion flags', function () {
    $config = validMediaConfig();
    $config['collections']['images']['conversions']['card']['non_queued'] = 'yes';

    ConfigValidator::validateMedia($config);
})->throws(InvalidConfigurationException::class, 'expected a boolean');

it('rejects an invalid collection disk', function () {
    $config = validMediaConfig();
    $config['collections']['images']['disk'] = '';

    ConfigValidator::validateMedia($config);
})->throws(InvalidConfigurationException::class, 'null or a non-empty disk name');

it('rejects a non-array conversions definition', function () {
    $config = validMediaConfig();
    $config['collections']['images']['conversions'] = 'card';

    ConfigValidator::validateMedia($config);
})->throws(InvalidConfigurationException::class, 'an array keyed by conversion name');
