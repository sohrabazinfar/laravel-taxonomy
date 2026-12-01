<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Tests\Support\Models;

use Illuminate\Database\Eloquent\Model;
use SohrabAzinfar\Taxonomy\Concerns\HasTaxonomies;
use SohrabAzinfar\Taxonomy\Contracts\HasTaxonomiesContract;

final class Video extends Model implements HasTaxonomiesContract
{
    use HasTaxonomies;

    /**
     * @var string
     */
    protected $table = 'test_videos';

    /**
     * @var bool
     */
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $guarded = [];
}
