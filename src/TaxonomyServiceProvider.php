<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use SohrabAzinfar\Taxonomy\Events\TermDeleted;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Services\TermMediaService;
use SohrabAzinfar\Taxonomy\Support\ConfigValidator;
use Throwable;

final class TaxonomyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/taxonomy.php', 'taxonomy');
        $this->mergeConfigFrom(__DIR__.'/../config/taxonomy-media.php', 'taxonomy-media');

        $this->app->singleton(TermMediaService::class);
    }

    public function boot(): void
    {
        $config = $this->app->make(Repository::class);

        ConfigValidator::validate($config->get('taxonomy'));
        ConfigValidator::validateMedia($config->get('taxonomy-media'));

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/taxonomy.php' => $this->app->configPath('taxonomy.php'),
            ], 'taxonomy-config');

            $this->publishes([
                __DIR__.'/../config/taxonomy-media.php' => $this->app->configPath('taxonomy-media.php'),
            ], 'taxonomy-media-config');
        }

        $this->registerMorphMap();
        $this->registerDeletionListener();
    }

    private function registerMorphMap(): void
    {
        $alias = config('taxonomy-media.morph_alias');

        if (! is_string($alias) || $alias === '') {
            return;
        }

        $existing = Relation::getMorphedModel($alias);

        if ($existing !== null && $existing !== Term::class) {
            $this->reportMorphAliasCollision($alias, $existing);

            return;
        }

        Relation::morphMap([$alias => Term::class]);
    }

    /**
     * Do not overwrite an application morph alias that already points at a
     * different class. Overwriting it would silently break the application's
     * own morph relations.
     */
    private function reportMorphAliasCollision(string $alias, string $existing): void
    {
        try {
            $logger = $this->app->make('log');

            $channel = config('taxonomy-media.cleanup.log_channel');

            if (is_string($channel) && $channel !== '') {
                $logger = $logger->channel($channel);
            }

            $logger->warning('Taxonomy media morph alias is already registered; leaving the application mapping untouched.', [
                'alias' => $alias,
                'existing' => $existing,
            ]);
        } catch (Throwable) {
            // Logging must never prevent the package from booting.
        }
    }

    private function registerDeletionListener(): void
    {
        Event::listen(TermDeleted::class, function (TermDeleted $event): void {
            if (! $event->force) {
                return;
            }

            try {
                $this->app->make(TermMediaService::class)->purgeOrphanedMedia();
            } catch (Throwable $exception) {
                $this->reportCleanupFailure($event->term->getKey(), $exception);
            }
        });
    }

    /**
     * The Term is already force deleted when this runs, so a thrown exception
     * would be misleading. Report the failure and leave it to the operator.
     */
    private function reportCleanupFailure(int|string $termId, Throwable $exception): void
    {
        try {
            $logger = $this->app->make('log');

            $channel = config('taxonomy-media.cleanup.log_channel');

            if (is_string($channel) && $channel !== '') {
                $logger = $logger->channel($channel);
            }

            $logger->error('Taxonomy media cleanup failed after a Term force delete.', [
                'term_id' => $termId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
        } catch (Throwable) {
            // Logging must never surface as a failure after a committed delete.
        }
    }
}
