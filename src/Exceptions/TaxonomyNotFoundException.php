<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Exceptions;

use InvalidArgumentException;

final class TaxonomyNotFoundException extends InvalidArgumentException
{
    public static function forIdentifier(string $identifier): self
    {
        return new self(sprintf('Taxonomy type [%s] is not defined in [config/taxonomy.php].', $identifier));
    }
}
