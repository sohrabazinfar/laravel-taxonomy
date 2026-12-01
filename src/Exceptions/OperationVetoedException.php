<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Exceptions;

use RuntimeException;

final class OperationVetoedException extends RuntimeException
{
    public static function forOperation(string $operation, int|string|null $identifier = null): self
    {
        $target = $identifier === null ? '' : sprintf(' for Term [%s]', (string) $identifier);

        return new self(sprintf(
            'The [%s] operation%s was vetoed by an event listener.',
            $operation,
            $target,
        ));
    }
}
