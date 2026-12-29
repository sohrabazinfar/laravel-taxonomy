<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Exceptions\InvalidConfigurationException;

it('crops landscape, portrait, and square images to exact dimensions', function (string $file, int $width, int $height) {
    configureImageConversion('card', [
        'width' => 640,
        'height' => 360,
        'fit' => 'crop',
        'non_queued' => true,
    ]);

    $term = termService()->create(termPayload());
    $media = mediaService()->addImage($term, makeColoredImageFile($file, $width, $height));

    expect(conversionDimensions($media, 'card'))->toBe([640, 360]);
})->with([
    'landscape' => ['landscape.png', 800, 450],
    'portrait' => ['portrait.png', 450, 800],
    'square' => ['square.png', 800, 800],
]);

it('preserves aspect ratio with contain fit', function () {
    configureImageConversion('card', [
        'width' => 640,
        'height' => 360,
        'fit' => 'contain',
        'non_queued' => true,
    ]);

    $term = termService()->create(termPayload());

    $landscape = mediaService()->addImage($term, makeColoredImageFile('landscape.png', 800, 450));
    $portrait = mediaService()->addImage($term, makeColoredImageFile('portrait.png', 450, 800));
    $square = mediaService()->addImage($term, makeColoredImageFile('square.png', 800, 800));

    expect(conversionDimensions($landscape, 'card'))->toBe([640, 360]);

    [$portraitWidth, $portraitHeight] = conversionDimensions($portrait, 'card');
    expect($portraitHeight)->toBe(360)
        ->and($portraitWidth)->toBeLessThan(640)
        ->and(abs(($portraitWidth / $portraitHeight) - (450 / 800)))->toBeLessThan(0.01);

    expect(conversionDimensions($square, 'card'))->toBe([360, 360]);
});

it('does not upsize small images with max fit', function () {
    configureImageConversion('card', [
        'width' => 640,
        'height' => 360,
        'fit' => 'max',
        'non_queued' => true,
    ]);

    $term = termService()->create(termPayload());

    $small = mediaService()->addImage($term, makeColoredImageFile('small.png', 300, 200));
    $large = mediaService()->addImage($term, makeColoredImageFile('large.png', 800, 450));
    $portrait = mediaService()->addImage($term, makeColoredImageFile('portrait.png', 450, 800));

    expect(conversionDimensions($small, 'card'))->toBe([300, 200])
        ->and(conversionDimensions($large, 'card'))->toBe([640, 360]);

    [$portraitWidth, $portraitHeight] = conversionDimensions($portrait, 'card');
    expect($portraitHeight)->toBe(360)
        ->and($portraitWidth)->toBeLessThan(640)
        ->and(abs(($portraitWidth / $portraitHeight) - (450 / 800)))->toBeLessThan(0.01);
});

it('pads images to exact dimensions with fill fit', function () {
    configureImageConversion('card', [
        'width' => 640,
        'height' => 360,
        'fit' => 'fill',
        'non_queued' => true,
    ]);

    $term = termService()->create(termPayload());
    $portrait = mediaService()->addImage($term, makeColoredImageFile('portrait.png', 450, 800));

    expect(conversionDimensions($portrait, 'card'))->toBe([640, 360]);
});

it('stretches images to exact dimensions with stretch fit', function () {
    configureImageConversion('card', [
        'width' => 640,
        'height' => 360,
        'fit' => 'stretch',
        'non_queued' => true,
    ]);

    $term = termService()->create(termPayload());
    $portrait = mediaService()->addImage($term, makeColoredImageFile('portrait.png', 450, 800));

    expect(conversionDimensions($portrait, 'card'))->toBe([640, 360]);
});

it('upscales and fills images with fill-max fit', function () {
    configureImageConversion('card', [
        'width' => 640,
        'height' => 360,
        'fit' => 'fill-max',
        'non_queued' => true,
    ]);

    $term = termService()->create(termPayload());
    $small = mediaService()->addImage($term, makeColoredImageFile('small.png', 300, 200));

    expect(conversionDimensions($small, 'card'))->toBe([640, 360]);
});

it('keeps the legacy aspect-ratio behavior when fit is omitted', function () {
    configureImageConversion('legacy', [
        'width' => 640,
        'height' => 360,
        'non_queued' => true,
    ]);

    $term = termService()->create(termPayload());
    $square = mediaService()->addImage($term, makeColoredImageFile('square.png', 800, 800));

    expect(conversionDimensions($square, 'legacy'))->toBe([360, 360]);
});

it('applies crop positions with crop fit', function () {
    configureImageConversions([
        'top' => [
            'width' => 640,
            'height' => 360,
            'fit' => 'crop',
            'crop_position' => 'top',
            'non_queued' => true,
        ],
        'bottom' => [
            'width' => 640,
            'height' => 360,
            'fit' => 'crop',
            'crop_position' => 'bottom',
            'non_queued' => true,
        ],
        'left' => [
            'width' => 640,
            'height' => 360,
            'fit' => 'crop',
            'crop_position' => 'left',
            'non_queued' => true,
        ],
        'right' => [
            'width' => 640,
            'height' => 360,
            'fit' => 'crop',
            'crop_position' => 'right',
            'non_queued' => true,
        ],
    ]);

    $term = termService()->create(termPayload());

    $top = mediaService()->addImage($term, makeTwoToneImageFile('vertical-split.png', 800, 800, 'horizontal'));
    $bottom = mediaService()->addImage($term, makeTwoToneImageFile('vertical-split-2.png', 800, 800, 'horizontal'));
    $left = mediaService()->addImage($term, makeTwoToneImageFile('horizontal-split.png', 1600, 450, 'vertical'));
    $right = mediaService()->addImage($term, makeTwoToneImageFile('horizontal-split-2.png', 1600, 450, 'vertical'));

    expect(conversionDimensions($top, 'top'))->toBe([640, 360])
        ->and(conversionDimensions($bottom, 'bottom'))->toBe([640, 360])
        ->and(conversionDimensions($left, 'left'))->toBe([640, 360])
        ->and(conversionDimensions($right, 'right'))->toBe([640, 360]);

    $topPixel = conversionPixelColor($top, 'top', 320, 180);
    $bottomPixel = conversionPixelColor($bottom, 'bottom', 320, 180);
    $leftPixel = conversionPixelColor($left, 'left', 320, 180);
    $rightPixel = conversionPixelColor($right, 'right', 320, 180);

    expect($topPixel['red'])->toBeGreaterThan($topPixel['blue'])
        ->and($bottomPixel['blue'])->toBeGreaterThan($bottomPixel['red'])
        ->and($leftPixel['red'])->toBeGreaterThan($leftPixel['blue'])
        ->and($rightPixel['blue'])->toBeGreaterThan($rightPixel['red']);
});

it('rejects invalid config when registering Term media collections', function () {
    config()->set('taxonomy-media.collections.images.conversions.card', [
        'width' => 640,
        'height' => 360,
        'fit' => 'zoom',
    ]);

    $term = termService()->create(termPayload());

    expect(fn () => mediaService()->addImage($term, makeColoredImageFile('invalid.png', 100, 100)))
        ->toThrow(InvalidConfigurationException::class, 'expected one of');
});
