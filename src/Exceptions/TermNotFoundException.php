<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Exceptions;

use RuntimeException;

final class TermNotFoundException extends RuntimeException
{
    public static function forIdentifier(int|string $identifier): self
    {
        return new self(sprintf('Term [%s] was not found.', (string) $identifier));
    }
}
