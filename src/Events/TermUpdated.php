<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use SohrabAzinfar\Taxonomy\Models\Term;

final readonly class TermUpdated implements ShouldDispatchAfterCommit
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        public Term $term,
        public array $attributes,
    ) {}
}
