<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use SohrabAzinfar\Taxonomy\Builders\TermBuilder;
use SohrabAzinfar\Taxonomy\Enums\TermStatus;
use SohrabAzinfar\Taxonomy\Support\ConfigValidator;
use SohrabAzinfar\Taxonomy\Support\MediaCollections;
use Spatie\Image\Enums\CropPosition;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\Conversions\Conversion;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string $taxonomy
 * @property string $language
 * @property int|null $parent_id
 * @property string $name
 * @property string $slug
 * @property string|null $name_key
 * @property string|null $slug_key
 * @property string|null $description
 * @property array<array-key, mixed>|null $meta
 * @property TermStatus $status
 * @property int $position
 * @property Carbon|null $published_at
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
final class Term extends Model implements HasMedia
{
    use InteractsWithMedia;
    use SoftDeletes;

    /**
     * @var string
     */
    protected $table = 'terms';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'taxonomy',
        'language',
        'name',
        'slug',
        'description',
        'meta',
        'status',
        'position',
        'published_at',
        'archived_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'meta' => 'array',
            'status' => TermStatus::class,
            'position' => 'integer',
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @param  QueryBuilder  $query
     */
    public function newEloquentBuilder($query): TermBuilder
    {
        return new TermBuilder($query);
    }

    /**
     * @return BelongsTo<Term, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Term::class, 'parent_id')->withTrashed();
    }

    /**
     * @return HasMany<Term, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Term::class, 'parent_id')
            ->orderBy('position')
            ->orderBy('id');
    }

    /**
     * Every model assigned to this Term, resolved per morph type.
     *
     * @return Collection<int, Model>
     */
    public function assignedModels(): Collection
    {
        $types = DB::table('termables')
            ->where('term_id', $this->getKey())
            ->distinct()
            ->pluck('termable_type');

        $models = new Collection;

        foreach ($types as $type) {
            if (! is_string($type)) {
                continue;
            }

            $models = $models->merge($this->assignedModelsOf($type));
        }

        return $models->values();
    }

    /**
     * @param  string  $modelClass  A model class name or registered morph alias.
     * @return Collection<int, Model>
     */
    public function assignedModelsOf(string $modelClass): Collection
    {
        $resolved = Relation::getMorphedModel($modelClass) ?? $modelClass;

        if (! is_a($resolved, Model::class, true)) {
            return new Collection;
        }

        /** @var Model $instance */
        $instance = new $resolved;

        /** @var Collection<int, Model> $models */
        $models = $instance->newQuery()
            ->whereIn(
                $instance->getKeyName(),
                DB::table('termables')
                    ->where('term_id', $this->getKey())
                    ->where('termable_type', $instance->getMorphClass())
                    ->pluck('termable_id'),
            )
            ->get();

        return $models;
    }

    public function registerMediaCollections(): void
    {
        ConfigValidator::validateMedia(config('taxonomy-media'));

        foreach (MediaCollections::definitions() as $name => $definition) {
            $collection = $this->addMediaCollection($name)
                ->acceptsMimeTypes(MediaCollections::mimeTypes($definition));

            $disk = $definition['disk'] ?? null;

            if (is_string($disk) && $disk !== '') {
                $collection->useDisk($disk);
            }

            $conversionsDisk = $definition['conversions_disk'] ?? null;

            if (is_string($conversionsDisk) && $conversionsDisk !== '') {
                $collection->storeConversionsOnDisk($conversionsDisk);
            }

            if (($definition['responsive_images'] ?? false) === true) {
                $collection->withResponsiveImages();
            }

            $conversions = MediaCollections::conversions($definition);

            if ($conversions !== []) {
                $collection->registerMediaConversions(function (?Media $media = null) use ($conversions): void {
                    $this->registerConfiguredMediaConversions($conversions);
                });
            }
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $conversions
     */
    private function registerConfiguredMediaConversions(array $conversions): void
    {
        foreach ($conversions as $name => $options) {
            $conversion = $this->addMediaConversion($name);

            $this->configureConversionDimensions($conversion, $options);

            $format = $options['format'] ?? null;

            if (is_string($format) && trim($format) !== '') {
                $conversion->format($format);
            }

            $quality = $options['quality'] ?? null;

            if (is_int($quality) && $quality > 0) {
                $conversion->quality($quality);
            }

            if (($options['non_queued'] ?? false) === true) {
                $conversion->nonQueued();
            }

            if (($options['keep_original_format'] ?? false) === true) {
                $conversion->keepOriginalImageFormat();
            }

            if (($options['responsive_images'] ?? false) === true) {
                $conversion->withResponsiveImages();
            }
        }
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function configureConversionDimensions(Conversion $conversion, array $options): void
    {
        $width = $options['width'] ?? null;
        $height = $options['height'] ?? null;
        $fitValue = $options['fit'] ?? null;

        $fit = is_string($fitValue) && trim($fitValue) !== ''
            ? Fit::tryFrom($fitValue)
            : null;

        if ($fit !== null && is_int($width) && $width > 0 && is_int($height) && $height > 0) {
            $cropPositionValue = $options['crop_position'] ?? null;

            $cropPosition = is_string($cropPositionValue) && trim($cropPositionValue) !== ''
                ? CropPosition::tryFrom($cropPositionValue)
                : null;

            if ($fit === Fit::Crop && $cropPosition !== null && $cropPosition !== CropPosition::Center) {
                [$cropCenterX, $cropCenterY] = $cropPosition->offsetPercentages();

                $conversion->focalCropAndResize($width, $height, $cropCenterX, $cropCenterY);

                return;
            }

            $conversion->fit($fit, $width, $height);

            return;
        }

        if (is_int($width) && $width > 0) {
            $conversion->width($width);
        }

        if (is_int($height) && $height > 0) {
            $conversion->height($height);
        }
    }
}
