<?php

declare(strict_types=1);

namespace SohrabAzinfar\TaxonomyMedia\Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Orchestra\Testbench\TestCase as Orchestra;
use SohrabAzinfar\Taxonomy\TaxonomyServiceProvider;
use SohrabAzinfar\TaxonomyMedia\TaxonomyMediaServiceProvider;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    /**
     * @param  Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            TaxonomyServiceProvider::class,
            MediaLibraryServiceProvider::class,
            TaxonomyMediaServiceProvider::class,
        ];
    }

    /**
     * @param  Application  $app
     */
    protected function getEnvironmentSetUp($app): void
    {
        $driver = (string) (getenv('DB_CONNECTION') ?: 'sqlite');

        $app['config']->set('database.default', $driver);

        if ($driver === 'sqlite') {
            $app['config']->set('database.connections.sqlite', [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ]);
        } else {
            $app['config']->set('database.connections.'.$driver, [
                'driver' => $driver,
                'host' => (string) (getenv('DB_HOST') ?: '127.0.0.1'),
                'port' => (string) (getenv('DB_PORT') ?: ($driver === 'pgsql' ? '5432' : '3306')),
                'database' => (string) (getenv('DB_DATABASE') ?: 'taxonomy'),
                'username' => (string) (getenv('DB_USERNAME') ?: 'taxonomy'),
                'password' => (string) (getenv('DB_PASSWORD') ?: 'secret'),
                'charset' => $driver === 'pgsql' ? 'utf8' : 'utf8mb4',
                'prefix' => '',
                'schema' => 'public',
                'sslmode' => 'prefer',
            ]);
        }

        $app['config']->set('filesystems.disks.media-test', [
            'driver' => 'local',
            'root' => storage_path('app/media-test'),
            'throw' => true,
        ]);

        $app['config']->set('media-library.disk_name', 'media-test');
    }

    protected function setUp(): void
    {
        parent::setUp();

        File::deleteDirectory(storage_path('app/media-test'));
        File::deleteDirectory(storage_path('app/media-sources'));
    }

    protected function tearDown(): void
    {
        Relation::morphMap([], false);
        Relation::requireMorphMap(false);

        parent::tearDown();
    }

    /**
     * Run without a wrapping transaction so after-commit events and real
     * force deletes are observable, matching the core event test harness.
     *
     * @return array<int, string>
     */
    protected function connectionsToTransact(): array
    {
        return [];
    }

    protected function defineDatabaseMigrations(): void
    {
        $existing = glob(database_path('migrations/*_create_media_table.php')) ?: [];

        if ($existing === []) {
            $this->artisan('vendor:publish', [
                '--provider' => MediaLibraryServiceProvider::class,
                '--tag' => 'medialibrary-migrations',
            ]);
        }
    }

    protected function refreshTestDatabase(): void
    {
        $this->artisan('migrate:fresh', $this->migrateFreshUsing());

        $this->app[Kernel::class]->setArtisan(null);
    }
}
