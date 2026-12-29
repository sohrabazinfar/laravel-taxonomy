<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use SohrabAzinfar\Taxonomy\Services\AssignmentService;
use SohrabAzinfar\Taxonomy\Services\BulkOperationService;
use SohrabAzinfar\Taxonomy\Services\TermDeletionService;
use SohrabAzinfar\Taxonomy\Services\TermHierarchyService;
use SohrabAzinfar\Taxonomy\Services\TermMediaService;
use SohrabAzinfar\Taxonomy\Services\TermService;
use SohrabAzinfar\Taxonomy\Tests\EventTestCase;
use SohrabAzinfar\Taxonomy\Tests\MediaTestCase;
use SohrabAzinfar\Taxonomy\Tests\TestCase;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature/*.php');

pest()->extend(EventTestCase::class)->in('Feature/Events');

pest()->extend(EventTestCase::class)->in('Feature/Bulk');

pest()->extend(EventTestCase::class)->in('Feature/Cache');

pest()->extend(TestCase::class)->in('Unit');

pest()->extend(MediaTestCase::class)->in('Feature/Media');

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function termPayload(array $overrides = []): array
{
    return [
        'taxonomy' => 'category',
        'language' => 'en',
        'name' => 'News',
        'slug' => 'news',
        ...$overrides,
    ];
}

function termService(): TermService
{
    return app(TermService::class);
}

function hierarchyService(): TermHierarchyService
{
    return app(TermHierarchyService::class);
}

function deletionService(): TermDeletionService
{
    return app(TermDeletionService::class);
}

function assignmentService(): AssignmentService
{
    return app(AssignmentService::class);
}

function bulkService(): BulkOperationService
{
    return app(BulkOperationService::class);
}

function enableTaxonomyCache(int $ttl = 3600): void
{
    config()->set('taxonomy.cache.enabled', true);
    config()->set('taxonomy.cache.ttl', $ttl);

    Cache::flush();
}

function disableTaxonomyCache(): void
{
    config()->set('taxonomy.cache.enabled', false);

    Cache::flush();
}

/**
 * @param  array<int, class-string>  $events
 * @return ArrayObject<int, object>
 */
function recordTaxonomyEvents(array $events): ArrayObject
{
    /** @var ArrayObject<int, object> $recorded */
    $recorded = new ArrayObject;

    foreach ($events as $event) {
        Event::listen($event, static function (object $instance) use ($recorded): void {
            $recorded->append($instance);
        });
    }

    return $recorded;
}

function mediaService(): TermMediaService
{
    return app(TermMediaService::class);
}

function hierarchicalCategory(string $children = 'restrict'): void
{
    config()->set('taxonomy.taxonomies.category.hierarchical', true);
    config()->set('taxonomy.taxonomies.category.deletion.children', $children);
}

function mediaSourcePath(string $fileName): string
{
    $directory = storage_path('app/media-sources');

    if (! is_dir($directory)) {
        mkdir($directory, 0777, true);
    }

    return $directory.'/'.$fileName;
}

function makeImageFile(string $fileName = 'image.png'): string
{
    $path = mediaSourcePath($fileName);

    file_put_contents($path, base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAAC0lEQVQImWNgQAYAAA4AAbGa6gYAAAAASUVORK5CYII=',
    ));

    return $path;
}

function makeTextFile(string $fileName = 'document.txt'): string
{
    $path = mediaSourcePath($fileName);

    file_put_contents($path, 'plain text attachment');

    return $path;
}

function makeBinaryFile(string $fileName = 'payload.bin'): string
{
    $path = mediaSourcePath($fileName);

    file_put_contents($path, "\x00\x01\x02\x03binary");

    return $path;
}

/**
 * @return list<string>
 */
function mediaStoredFiles(): array
{
    $root = storage_path('app/media-test');

    if (! is_dir($root)) {
        return [];
    }

    $files = [];

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
    );

    foreach ($iterator as $file) {
        if ($file instanceof SplFileInfo && $file->isFile()) {
            $files[] = $file->getPathname();
        }
    }

    sort($files);

    return $files;
}

/**
 * Run a callback with a temporary Media model event listener that throws,
 * restoring the original listeners afterwards.
 *
 * @template TReturn
 *
 * @param  Closure(): TReturn  $callback
 * @return TReturn
 */
function withFailingMediaEvent(string $event, Closure $callback): mixed
{
    $dispatcher = Media::getEventDispatcher();

    if ($dispatcher === null) {
        throw new RuntimeException('Media model has no event dispatcher.');
    }

    $key = 'eloquent.'.$event.': '.Media::class;
    $original = $dispatcher->getListeners($key);

    $dispatcher->listen($key, static function (): void {
        throw new RuntimeException('simulated media failure');
    });

    try {
        return $callback();
    } finally {
        $dispatcher->forget($key);

        foreach ($original as $listener) {
            $dispatcher->listen($key, $listener);
        }
    }
}

function makeColoredImageFile(string $fileName, int $width, int $height, int $red = 255, int $green = 0, int $blue = 0): string
{
    $path = mediaSourcePath($fileName);

    $image = imagecreatetruecolor($width, $height);

    if ($image === false) {
        throw new RuntimeException('Could not create test image.');
    }

    $color = imagecolorallocate($image, $red, $green, $blue);

    if ($color === false) {
        throw new RuntimeException('Could not allocate test image color.');
    }

    imagefill($image, 0, 0, $color);
    imagepng($image, $path);
    imagedestroy($image);

    return $path;
}

/**
 * Create a two-tone image. A horizontal split paints the top half red and the
 * bottom half blue. A vertical split paints the left half red and the right
 * half blue.
 */
function makeTwoToneImageFile(string $fileName, int $width, int $height, string $split = 'horizontal'): string
{
    $path = mediaSourcePath($fileName);

    $image = imagecreatetruecolor($width, $height);

    if ($image === false) {
        throw new RuntimeException('Could not create test image.');
    }

    $red = imagecolorallocate($image, 255, 0, 0);
    $blue = imagecolorallocate($image, 0, 0, 255);

    if ($red === false || $blue === false) {
        throw new RuntimeException('Could not allocate test image colors.');
    }

    if ($split === 'vertical') {
        $half = intdiv($width, 2);
        imagefilledrectangle($image, 0, 0, $half - 1, $height - 1, $red);
        imagefilledrectangle($image, $half, 0, $width - 1, $height - 1, $blue);
    } else {
        $half = intdiv($height, 2);
        imagefilledrectangle($image, 0, 0, $width - 1, $half - 1, $red);
        imagefilledrectangle($image, 0, $half, $width - 1, $height - 1, $blue);
    }

    imagepng($image, $path);
    imagedestroy($image);

    return $path;
}

/**
 * @return array{0: int, 1: int}
 */
function conversionDimensions(Media $media, string $conversion): array
{
    $media->refresh();

    if (! $media->hasGeneratedConversion($conversion)) {
        throw new RuntimeException(sprintf('Conversion [%s] was not generated.', $conversion));
    }

    $path = $media->getPath($conversion);

    if (! is_file($path)) {
        throw new RuntimeException(sprintf('Conversion file [%s] does not exist.', $path));
    }

    $dimensions = getimagesize($path);

    if ($dimensions === false) {
        throw new RuntimeException(sprintf('Could not read conversion dimensions from [%s].', $path));
    }

    return [(int) $dimensions[0], (int) $dimensions[1]];
}

/**
 * @return array{red: int, green: int, blue: int}
 */
function conversionPixelColor(Media $media, string $conversion, int $x = 0, int $y = 0): array
{
    $media->refresh();

    if (! $media->hasGeneratedConversion($conversion)) {
        throw new RuntimeException(sprintf('Conversion [%s] was not generated.', $conversion));
    }

    $path = $media->getPath($conversion);
    $image = imagecreatefromstring((string) file_get_contents($path));

    if ($image === false) {
        throw new RuntimeException(sprintf('Could not read conversion image [%s].', $path));
    }

    $pixel = imagecolorat($image, $x, $y);

    if ($pixel === false) {
        throw new RuntimeException(sprintf('Could not read pixel [%d,%d].', $x, $y));
    }

    imagedestroy($image);

    return [
        'red' => ($pixel >> 16) & 0xFF,
        'green' => ($pixel >> 8) & 0xFF,
        'blue' => $pixel & 0xFF,
    ];
}

/**
 * @param  array<string, mixed>  $options
 */
function configureImageConversion(string $name, array $options): void
{
    configureImageConversions([$name => $options]);
}

/**
 * @param  array<string, array<string, mixed>>  $conversions
 */
function configureImageConversions(array $conversions): void
{
    config()->set('taxonomy-media.collections.images.conversions', $conversions);
}
