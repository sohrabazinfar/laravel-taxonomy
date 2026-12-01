<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Exceptions;

use InvalidArgumentException;

final class InvalidParentException extends InvalidArgumentException
{
    public static function notFound(int|string $identifier): self
    {
        return new self(sprintf('Parent term [%s] was not found.', (string) $identifier));
    }

    public static function trashed(int|string $identifier): self
    {
        return new self(sprintf('Parent term [%s] is soft deleted and cannot be used as a parent.', (string) $identifier));
    }

    public static function incompatibleScope(int|string $identifier): self
    {
        return new self(sprintf(
            'Parent term [%s] does not belong to the same taxonomy and language as the term.',
            (string) $identifier,
        ));
    }

    public static function childrenExist(int|string $identifier): self
    {
        return new self(sprintf(
            'Term [%s] cannot be deleted while it still has child terms.',
            (string) $identifier,
        ));
    }

    /**
     * @param  list<int|string>  $expected
     */
    public static function invalidOrder(array $expected): self
    {
        return new self(sprintf(
            'The supplied order must contain exactly the current sibling identifiers [%s].',
            implode(', ', array_map(static fn (int|string $id): string => (string) $id, $expected)),
        ));
    }
}
