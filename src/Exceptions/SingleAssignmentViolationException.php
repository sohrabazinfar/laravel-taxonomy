<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Exceptions;

use RuntimeException;

final class SingleAssignmentViolationException extends RuntimeException
{
    public static function forModel(string $modelClass, string $taxonomy): self
    {
        return new self(sprintf(
            'Model [%s] already has a Term from taxonomy [%s], which allows only a single assignment.',
            $modelClass,
            $taxonomy,
        ));
    }
}
