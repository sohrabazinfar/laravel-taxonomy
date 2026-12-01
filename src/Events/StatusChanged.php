<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use SohrabAzinfar\Taxonomy\Enums\TermStatus;
use SohrabAzinfar\Taxonomy\Models\Term;

final readonly class StatusChanged implements ShouldDispatchAfterCommit
{
    public function __construct(
        public Term $term,
        public TermStatus $oldStatus,
        public TermStatus $newStatus,
    ) {}
}
