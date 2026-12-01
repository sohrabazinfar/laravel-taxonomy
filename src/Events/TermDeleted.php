<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use SohrabAzinfar\Taxonomy\Models\Term;

final readonly class TermDeleted implements ShouldDispatchAfterCommit
{
    public function __construct(
        public Term $term,
        public bool $force = false,
    ) {}
}
