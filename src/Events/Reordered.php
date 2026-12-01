<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class Reordered implements ShouldDispatchAfterCommit
{
    /**
     * @param  list<int|string>  $orderedIds
     */
    public function __construct(
        public string $taxonomy,
        public string $language,
        public int|string|null $parentId,
        public array $orderedIds,
    ) {}
}
