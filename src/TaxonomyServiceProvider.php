<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\ServiceProvider;
use SohrabAzinfar\Taxonomy\Support\ConfigValidator;

final class TaxonomyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/taxonomy.php', 'taxonomy');
    }

    public function boot(): void
    {
        ConfigValidator::validate($this->app->make(Repository::class)->get('taxonomy'));

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/taxonomy.php' => $this->app->configPath('taxonomy.php'),
            ], 'taxonomy-config');
        }
    }
}
