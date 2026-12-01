<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Events;

use SohrabAzinfar\Taxonomy\Events\Concerns\CancelsOperation;

final class TermCreating
{
    use CancelsOperation;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(public readonly array $attributes) {}
}
