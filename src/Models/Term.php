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
final class Term extends Model
{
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
}
