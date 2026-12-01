<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Exceptions;

use InvalidArgumentException;

final class InvalidQueryException extends InvalidArgumentException
{
    public static function missingTaxonomyContext(string $method): self
    {
        return new self(sprintf(
            'Query method [%s] requires a taxonomy context; call terms(\'taxonomy\') or whereTaxonomy() first.',
            $method,
        ));
    }

    public static function taxonomyMismatch(string $method, string $context, string $target): self
    {
        return new self(sprintf(
            'Query method [%s] cannot mix taxonomy [%s] with a Term from taxonomy [%s].',
            $method,
            $context,
            $target,
        ));
    }

    public static function languageMismatch(string $method, string $context, string $target): self
    {
        return new self(sprintf(
            'Query method [%s] cannot mix language [%s] with a Term from language [%s].',
            $method,
            $context,
            $target,
        ));
    }

    public static function invalidMetaKey(string $key): self
    {
        return new self(sprintf(
            'Metadata key [%s] is invalid; keys must be non-empty and must not contain JSON path characters (., ->, [, ]).',
            $key,
        ));
    }

    public static function unsupportedMetaValue(string $type): self
    {
        return new self(sprintf(
            'Metadata filter values of type [%s] are not supported; use a string, integer, float, or null.',
            $type,
        ));
    }
}
