<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Tests\Support\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use SohrabAzinfar\Taxonomy\Concerns\HasTaxonomies;
use SohrabAzinfar\Taxonomy\Contracts\HasTaxonomiesContract;

final class ScopedPost extends Model implements HasTaxonomiesContract
{
    use HasTaxonomies;

    /**
     * @var string
     */
    protected $table = 'test_posts';

    /**
     * @var bool
     */
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $guarded = [];

    protected static function booted(): void
    {
        self::addGlobalScope('always_empty', function (Builder $query): void {
            $query->whereRaw('1 = 0');
        });
    }
}
