<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Events\Concerns;

trait CancelsOperation
{
    private bool $cancelled = false;

    public function cancel(): void
    {
        $this->cancelled = true;
    }

    public function isCancelled(): bool
    {
        return $this->cancelled;
    }
}
