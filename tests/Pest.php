<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use SohrabAzinfar\Taxonomy\Services\AssignmentService;
use SohrabAzinfar\Taxonomy\Services\BulkOperationService;
use SohrabAzinfar\Taxonomy\Services\TermDeletionService;
use SohrabAzinfar\Taxonomy\Services\TermHierarchyService;
use SohrabAzinfar\Taxonomy\Services\TermService;
use SohrabAzinfar\Taxonomy\Tests\EventTestCase;
use SohrabAzinfar\Taxonomy\Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature/*.php');

pest()->extend(EventTestCase::class)->in('Feature/Events');

pest()->extend(EventTestCase::class)->in('Feature/Bulk');

pest()->extend(EventTestCase::class)->in('Feature/Cache');

pest()->extend(TestCase::class)->in('Unit');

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
