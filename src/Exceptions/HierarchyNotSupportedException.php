<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Exceptions;

use LogicException;

final class HierarchyNotSupportedException extends LogicException
{
    public static function forTaxonomy(string $taxonomy): self
    {
        return new self(sprintf(
            'Taxonomy [%s] does not support hierarchy operations because it is not hierarchical.',
            $taxonomy,
        ));
    }
}
