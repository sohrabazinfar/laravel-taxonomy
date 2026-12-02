<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Services\TermDeletionService;
use SohrabAzinfar\Taxonomy\Services\TermHierarchyService;
use SohrabAzinfar\Taxonomy\Services\TermService;
use SohrabAzinfar\TaxonomyMedia\Services\TermMediaService;
use SohrabAzinfar\TaxonomyMedia\Tests\TestCase;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

pest()->extend(TestCase::class)->in('Feature');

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
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg==',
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
