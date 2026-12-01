<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Events;

use SohrabAzinfar\Taxonomy\Events\Concerns\CancelsOperation;
use SohrabAzinfar\Taxonomy\Models\Term;

final class TermUpdating
{
    use CancelsOperation;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        public readonly Term $term,
        public readonly array $attributes,
    ) {}
}
