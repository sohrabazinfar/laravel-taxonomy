<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Tests;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\File;

abstract class MediaTestCase extends EventTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        File::deleteDirectory(storage_path('app/media-test'));
        File::deleteDirectory(storage_path('app/media-alt'));
        File::deleteDirectory(storage_path('app/media-sources'));
    }

    protected function tearDown(): void
    {
        Relation::morphMap([], false);
        Relation::requireMorphMap(false);

        parent::tearDown();
    }
}
