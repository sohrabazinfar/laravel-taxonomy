<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Exceptions;

use InvalidArgumentException;

final class InvalidMetadataException extends InvalidArgumentException
{
    public static function invalidKey(string $key): self
    {
        return new self(sprintf(
            'Metadata key [%s] is invalid; keys must be non-empty strings.',
            $key,
        ));
    }

    public static function unsupportedValue(string $path, string $type): self
    {
        return new self(sprintf(
            'Metadata value at [%s] of type [%s] is not JSON compatible.',
            $path,
            $type,
        ));
    }
}
