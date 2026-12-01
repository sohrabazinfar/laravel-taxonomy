<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Exceptions;

use InvalidArgumentException;

final class DuplicateNameException extends InvalidArgumentException
{
    public static function forName(string $name, string $taxonomy, string $language): self
    {
        return new self(sprintf(
            'The name [%s] already exists for taxonomy [%s] in language [%s].',
            $name,
            $taxonomy,
            $language,
        ));
    }
}
