<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Exceptions;

use InvalidArgumentException;

final class InvalidLanguageException extends InvalidArgumentException
{
    /**
     * @param  list<string>  $allowed
     */
    public static function notAllowed(string $language, string $taxonomy, array $allowed): self
    {
        return new self(sprintf(
            'Language [%s] is not allowed for taxonomy [%s]. Allowed languages: [%s].',
            $language,
            $taxonomy,
            implode(', ', $allowed),
        ));
    }

    /**
     * @param  list<string>  $allowed
     */
    public static function defaultNotAllowed(string $language, string $taxonomy, array $allowed): self
    {
        return new self(sprintf(
            'The default language [%s] is not allowed for taxonomy [%s]; supply a language explicitly. Allowed languages: [%s].',
            $language,
            $taxonomy,
            implode(', ', $allowed),
        ));
    }
}
