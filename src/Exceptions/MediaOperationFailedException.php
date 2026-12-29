<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Exceptions;

use RuntimeException;
use Throwable;

final class MediaOperationFailedException extends RuntimeException
{
    public static function fileMissing(string $path): self
    {
        return new self(sprintf('The media source file [%s] does not exist or is not readable.', $path));
    }

    public static function couldNotAdd(string $path, string $collection, Throwable $previous): self
    {
        return new self(
            sprintf('Could not add [%s] to the [%s] media collection: %s', $path, $collection, $previous->getMessage()),
            0,
            $previous,
        );
    }

    public static function mediaNotFound(int|string $identifier, int|string $termId): self
    {
        return new self(sprintf(
            'Media [%s] does not belong to Term [%s].',
            (string) $identifier,
            (string) $termId,
        ));
    }
}
