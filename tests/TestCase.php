<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Tests;

use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase as Orchestra;
use SohrabAzinfar\Taxonomy\TaxonomyServiceProvider;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;

abstract class TestCase extends Orchestra
{
    /**
     * @param  Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            TaxonomyServiceProvider::class,
            MediaLibraryServiceProvider::class,
        ];
    }

    /**
     * @param  Application  $app
     */
    protected function getEnvironmentSetUp($app): void
    {
        $connection = (string) (getenv('DB_CONNECTION') ?: 'sqlite');

        $app['config']->set('filesystems.disks.media-test', [
            'driver' => 'local',
            'root' => storage_path('app/media-test'),
            'throw' => true,
        ]);

        $app['config']->set('media-library.disk_name', 'media-test');

        if ($connection === 'sqlite') {
            $app['config']->set('database.default', 'sqlite');
            $app['config']->set('database.connections.sqlite', [
                'driver' => 'sqlite',
                'database' => getenv('DB_DATABASE') ?: ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ]);

            return;
        }

        $driver = in_array($connection, ['mysql', 'mariadb', 'pgsql'], true) ? $connection : 'mysql';

        $encoding = $driver === 'pgsql'
            ? ['charset' => 'utf8']
            : ['charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'];

        $app['config']->set('database.default', 'test');
        $app['config']->set('database.connections.test', [
            'driver' => $driver,
            'host' => getenv('DB_HOST') ?: '127.0.0.1',
            'port' => getenv('DB_PORT') ?: match ($driver) {
                'pgsql' => 5432,
                default => 3306,
            },
            'database' => getenv('DB_DATABASE') ?: 'taxonomy',
            'username' => getenv('DB_USERNAME') ?: 'root',
            'password' => getenv('DB_PASSWORD') ?: '',
            ...$encoding,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->publishMediaLibraryMigration();
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
    }

    protected function publishMediaLibraryMigration(): void
    {
        $existing = glob(database_path('migrations/*_create_media_table.php')) ?: [];

        if ($existing === []) {
            $this->artisan('vendor:publish', [
                '--provider' => MediaLibraryServiceProvider::class,
                '--tag' => 'medialibrary-migrations',
            ]);
        }
    }
}
