<?php

declare(strict_types=1);

namespace SohrabAzinfar\TaxonomyMedia\Exceptions;

use InvalidArgumentException;

final class InvalidFeaturedMediaException extends InvalidArgumentException
{
    public static function notAnImageOfTerm(int|string $identifier, int|string $termId): self
    {
        return new self(sprintf(
            'Media [%s] is not an image belonging to Term [%s] and cannot be featured.',
            (string) $identifier,
            (string) $termId,
        ));
    }
}
