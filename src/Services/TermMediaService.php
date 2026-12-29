<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidFeaturedMediaException;
use SohrabAzinfar\Taxonomy\Exceptions\MediaOperationFailedException;
use SohrabAzinfar\Taxonomy\Exceptions\TermNotFoundException;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Support\ConfigValidator;
use SohrabAzinfar\Taxonomy\Support\MediaCollections;
use Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection as SpatieMediaCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

final class TermMediaService
{
    public function addImage(Term $term, string $path, ?string $name = null, ?string $fileName = null): Media
    {
        return $this->addMedia($term, $path, MediaCollections::IMAGES, $name, $fileName);
    }

    public function addAttachment(Term $term, string $path, ?string $name = null, ?string $fileName = null): Media
    {
        return $this->addMedia($term, $path, MediaCollections::ATTACHMENTS, $name, $fileName);
    }

    public function addMedia(
        Term $term,
        string $path,
        string $collection,
        ?string $name = null,
        ?string $fileName = null,
    ): Media {
        ConfigValidator::validateMedia(config('taxonomy-media'));

        if (! MediaCollections::isConfigured($collection)) {
            throw new InvalidArgumentException(sprintf(
                'Media collection [%s] is not configured in [taxonomy-media.collections].',
                $collection,
            ));
        }

        if (! is_file($path) || ! is_readable($path)) {
            throw MediaOperationFailedException::fileMissing($path);
        }

        return DB::transaction(function () use ($term, $path, $collection, $name, $fileName): Media {
            $locked = $this->lockTerm($term);

            $attempt = Str::uuid()->toString();

            $adder = $locked->addMedia($path)
                ->preservingOriginal()
                ->withCustomProperties([MediaCollections::ATTEMPT_PROPERTY => $attempt]);

            if ($name !== null && trim($name) !== '') {
                $adder->usingName($name);
            }

            if ($fileName !== null && trim($fileName) !== '') {
                $adder->usingFileName($fileName);
            }

            try {
                $media = $adder->toMediaCollection($collection);
            } catch (Throwable $exception) {
                $this->purgeAttempt($locked, $attempt, $exception);

                throw MediaOperationFailedException::couldNotAdd($path, $collection, $exception);
            }

            $this->forgetAttemptMarker($media);

            return $media;
        });
    }

    /**
     * @return SpatieMediaCollection<int, Media>
     */
    public function images(Term $term): SpatieMediaCollection
    {
        return $this->media($term, MediaCollections::IMAGES);
    }

    /**
     * @return SpatieMediaCollection<int, Media>
     */
    public function attachments(Term $term): SpatieMediaCollection
    {
        return $this->media($term, MediaCollections::ATTACHMENTS);
    }

    /**
     * @return SpatieMediaCollection<int, Media>
     */
    public function media(Term $term, string $collection): SpatieMediaCollection
    {
        return $this->mediaForTerm($this->findTerm($term), $collection);
    }

    public function featuredImage(Term $term): ?Media
    {
        foreach ($this->mediaForTerm($this->findTerm($term), MediaCollections::IMAGES) as $image) {
            if ($this->isFeatured($image)) {
                return $image;
            }
        }

        return null;
    }

    public function setFeaturedImage(Term $term, Media|int|string $media): Media
    {
        $identifier = $media instanceof Media ? $media->getKey() : $media;

        return DB::transaction(function () use ($term, $identifier): Media {
            $locked = $this->lockTerm($term);

            $target = $this->mediaQuery(includeTrashed: false)
                ->where('model_id', (string) $locked->getKey())
                ->whereKey($identifier)
                ->where('collection_name', MediaCollections::IMAGES)
                ->first();

            if (! $target instanceof Media) {
                throw InvalidFeaturedMediaException::notAnImageOfTerm($identifier, $locked->getKey());
            }

            $targetKey = (int) $target->getKey();

            foreach ($this->mediaForTerm($locked, MediaCollections::IMAGES) as $image) {
                $shouldBeFeatured = (int) $image->getKey() === $targetKey;

                if ($this->isFeatured($image) !== $shouldBeFeatured) {
                    $image->setCustomProperty(MediaCollections::FEATURED_PROPERTY, $shouldBeFeatured);
                    $image->save();
                }
            }

            /** @var Media $fresh */
            $fresh = $target->refresh();

            return $fresh;
        });
    }

    public function clearFeaturedImage(Term $term): void
    {
        DB::transaction(function () use ($term): void {
            $locked = $this->lockTerm($term);

            foreach ($this->mediaForTerm($locked, MediaCollections::IMAGES) as $image) {
                if ($this->isFeatured($image)) {
                    $image->setCustomProperty(MediaCollections::FEATURED_PROPERTY, false);
                    $image->save();
                }
            }
        });
    }

    public function deleteMedia(Term $term, Media|int|string $media): void
    {
        $identifier = $media instanceof Media ? $media->getKey() : $media;

        DB::transaction(function () use ($term, $identifier): void {
            $locked = $this->lockTerm($term, allowTrashed: true);

            $target = $this->mediaQuery(includeTrashed: false)
                ->where('model_id', (string) $locked->getKey())
                ->whereKey($identifier)
                ->first();

            if (! $target instanceof Media) {
                throw MediaOperationFailedException::mediaNotFound($identifier, $locked->getKey());
            }

            $target->delete();
        });
    }

    /**
     * Permanently delete every media item for the given Term identifiers.
     *
     * This is an explicit destructive purge: it does not check whether the
     * Term still exists. Callers are responsible for passing the intended ids.
     *
     * @param  array<int, int|string>  $termIds
     * @return int Number of media items deleted.
     */
    public function purgeForTerms(array $termIds): int
    {
        $ids = array_values(array_unique(array_map(
            static fn (int|string $id): int => (int) $id,
            $termIds,
        )));

        if ($ids === []) {
            return 0;
        }

        return DB::transaction(fn (): int => $this->deleteMediaQuery(
            $this->mediaQuery()->whereIn('model_id', $ids),
        ));
    }

    /**
     * Permanently delete media whose Term no longer exists.
     *
     * This runs after a force delete commits, so it reflects the rows the
     * deletion actually removed. A Term that was moved out of a cascade
     * subtree still exists and keeps its media; a Term created and deleted
     * during the operation is swept even though it was never snapshotted.
     *
     * @return int Number of media items deleted.
     */
    public function purgeOrphanedMedia(): int
    {
        // Read every Term id, including trashed rows and rows hidden by an
        // application global scope (for example a tenant scope). A global
        // scope on Term must not make a live Term look orphaned, because that
        // would delete its media.
        $termIds = Term::withoutGlobalScopes()
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $lookup = array_fill_keys($termIds, true);

        return DB::transaction(function () use ($lookup): int {
            $deleted = 0;

            try {
                $this->mediaQuery()
                    ->chunkById(500, function ($mediaItems) use ($lookup, &$deleted): void {
                        foreach ($mediaItems as $media) {
                            if (isset($lookup[(int) $media->model_id])) {
                                continue;
                            }

                            if ($media->forceDelete()) {
                                $deleted++;
                            }
                        }
                    });
            } catch (Throwable $exception) {
                $this->reportFailure('Taxonomy media orphan purge failed.', [
                    'deleted_before_failure' => $deleted,
                ], $exception);

                throw $exception;
            }

            return $deleted;
        });
    }

    /**
     * Remove only the media row created by the failed attempt. Never delete
     * media that another request added to the same Term concurrently.
     */
    private function purgeAttempt(Term $owner, string $attempt, Throwable $original): void
    {
        try {
            foreach ($owner->media()->get() as $media) {
                if ($media->getCustomProperty(MediaCollections::ATTEMPT_PROPERTY) === $attempt) {
                    $media->forceDelete();
                }
            }
        } catch (Throwable $cleanupFailure) {
            $this->reportFailure('Taxonomy media compensation failed after an add error.', [
                'term_id' => $owner->getKey(),
                'attempt' => $attempt,
                'original_exception' => $original::class,
                'original_message' => $original->getMessage(),
            ], $cleanupFailure);
        }
    }

    private function forgetAttemptMarker(Media $media): void
    {
        try {
            $media->forgetCustomProperty(MediaCollections::ATTEMPT_PROPERTY);
            $media->save();
        } catch (Throwable $exception) {
            // The marker is internal and harmless if it survives; the media
            // itself was added successfully, so do not fail the call.
            $this->reportFailure('Taxonomy media attempt marker could not be removed.', [
                'media_id' => $media->getKey(),
            ], $exception);
        }
    }

    /**
     * @param  Builder<Media>  $query
     */
    private function deleteMediaQuery(Builder $query): int
    {
        $deleted = 0;

        $query->chunkById(500, function ($mediaItems) use (&$deleted): void {
            foreach ($mediaItems as $media) {
                if ($media->forceDelete()) {
                    $deleted++;
                }
            }
        });

        return $deleted;
    }

    /**
     * @return SpatieMediaCollection<int, Media>
     */
    private function mediaForTerm(Term $owner, string $collection): SpatieMediaCollection
    {
        $media = $this->mediaQuery(includeTrashed: false)
            ->where('model_id', (string) $owner->getKey())
            ->where('collection_name', $collection)
            ->orderBy('order_column')
            ->orderBy('id')
            ->get();

        return new SpatieMediaCollection($media->all());
    }

    /**
     * @return Builder<Media>
     */
    private function mediaQuery(bool $includeTrashed = true): Builder
    {
        /** @var class-string<Media> $mediaClass */
        $mediaClass = (string) config('media-library.media_model', Media::class);

        $query = $mediaClass::query()->whereIn('model_type', $this->morphClasses());

        if ($includeTrashed && in_array(SoftDeletes::class, class_uses_recursive($mediaClass), true)) {
            /** @phpstan-ignore-next-line The custom media model may use SoftDeletes. */
            $query = $query->withTrashed();
        }

        return $query;
    }

    /**
     * The stored morph type can be the Term FQCN, a configured alias, or a
     * legacy value left over from an earlier configuration.
     *
     * @return list<string>
     */
    private function morphClasses(): array
    {
        $classes = [(new Term)->getMorphClass(), Term::class];

        foreach (Relation::morphMap() as $alias => $class) {
            if ($class === Term::class) {
                $classes[] = (string) $alias;
            }
        }

        foreach ((array) config('taxonomy-media.legacy_morph_aliases', []) as $alias) {
            if (is_string($alias) && $alias !== '') {
                $classes[] = $alias;
            }
        }

        return array_values(array_unique($classes));
    }

    private function findTerm(Term $term): Term
    {
        $found = Term::withoutGlobalScopes()->whereKey($term->getKey())->first();

        if (! $found instanceof Term) {
            throw TermNotFoundException::forIdentifier($term->getKey());
        }

        return $found;
    }

    private function lockTerm(Term $term, bool $allowTrashed = false): Term
    {
        $locked = Term::withoutGlobalScopes()->whereKey($term->getKey())->lockForUpdate()->first();

        if ($locked === null || (! $allowTrashed && $locked->trashed())) {
            throw TermNotFoundException::forIdentifier($term->getKey());
        }

        return $locked;
    }

    private function isFeatured(Media $media): bool
    {
        return (bool) $media->getCustomProperty(MediaCollections::FEATURED_PROPERTY, false);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function reportFailure(string $message, array $context, Throwable $exception): void
    {
        try {
            $logger = app('log');

            $channel = config('taxonomy-media.cleanup.log_channel');

            if (is_string($channel) && $channel !== '') {
                $logger = $logger->channel($channel);
            }

            $logger->error($message, [
                ...$context,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
        } catch (Throwable) {
            // Logging must never surface as a second failure.
        }
    }
}
