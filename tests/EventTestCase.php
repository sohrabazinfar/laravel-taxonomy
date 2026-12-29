<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Orchestra\Testbench\load_migration_paths;

abstract class EventTestCase extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<int, string>
     */
    protected function connectionsToTransact(): array
    {
        return [];
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->publishMediaLibraryMigration();
        load_migration_paths($this->app, __DIR__.'/database/migrations');
    }

    protected function refreshTestDatabase(): void
    {
        $this->artisan('migrate:fresh', $this->migrateFreshUsing());

        $this->app[Kernel::class]->setArtisan(null);
    }
}
