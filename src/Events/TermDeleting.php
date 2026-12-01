<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Events;

use SohrabAzinfar\Taxonomy\Events\Concerns\CancelsOperation;
use SohrabAzinfar\Taxonomy\Models\Term;

final class TermDeleting
{
    use CancelsOperation;

    public function __construct(
        public readonly Term $term,
        public readonly bool $force = false,
    ) {}
}
