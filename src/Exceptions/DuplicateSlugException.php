<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Exceptions;

use InvalidArgumentException;

final class DuplicateSlugException extends InvalidArgumentException
{
    public static function forSlug(string $slug, string $taxonomy, string $language): self
    {
        return new self(sprintf(
            'The slug [%s] already exists for taxonomy [%s] in language [%s].',
            $slug,
            $taxonomy,
            $language,
        ));
    }
}
