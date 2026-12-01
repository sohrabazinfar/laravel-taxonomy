<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Exceptions;

use RuntimeException;

final class CircularHierarchyException extends RuntimeException
{
    public static function selfParent(int|string $identifier): self
    {
        return new self(sprintf('Term [%s] cannot be its own parent.', (string) $identifier));
    }

    public static function descendantParent(int|string $identifier): self
    {
        return new self(sprintf(
            'Term [%s] cannot be moved under one of its own descendants.',
            (string) $identifier,
        ));
    }

    public static function detected(int|string $identifier): self
    {
        return new self(sprintf(
            'A circular hierarchy was detected while traversing term [%s].',
            (string) $identifier,
        ));
    }
}
