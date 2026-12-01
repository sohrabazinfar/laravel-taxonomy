<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Tests\Support\Models;

use Illuminate\Database\Eloquent\Model;

final class PlainModel extends Model
{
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
}
