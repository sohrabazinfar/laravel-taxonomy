<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Database\Eloquent\Model;
use SohrabAzinfar\Taxonomy\Models\Term;

final readonly class TermDetached implements ShouldDispatchAfterCommit
{
    public function __construct(
        public Term $term,
        public Model $model,
    ) {}
}
