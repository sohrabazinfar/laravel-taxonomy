<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Exceptions;

use InvalidArgumentException;

final class AssignmentNotAllowedException extends InvalidArgumentException
{
    public static function ineligibleModel(string $modelClass): self
    {
        return new self(sprintf(
            'Model [%s] cannot receive taxonomy assignments because it does not implement [%s].',
            $modelClass,
            'SohrabAzinfar\\Taxonomy\\Contracts\\HasTaxonomiesContract',
        ));
    }

    public static function modelNotAllowed(string $modelClass, string $taxonomy): self
    {
        return new self(sprintf(
            'Model [%s] is not allowed to receive assignments for taxonomy [%s].',
            $modelClass,
            $taxonomy,
        ));
    }

    public static function trashedTerm(int|string $identifier): self
    {
        return new self(sprintf(
            'Term [%s] is soft deleted and cannot be assigned.',
            (string) $identifier,
        ));
    }

    public static function taxonomyMismatch(int|string $identifier, string $taxonomy): self
    {
        return new self(sprintf(
            'Term [%s] does not belong to taxonomy [%s].',
            (string) $identifier,
            $taxonomy,
        ));
    }

    public static function unsavedModel(string $modelClass): self
    {
        return new self(sprintf(
            'Model [%s] must be persisted with a primary key before a single-assignment write.',
            $modelClass,
        ));
    }

    public static function unlockableModel(string $modelClass, int|string $key): self
    {
        return new self(sprintf(
            'Model [%s:%s] could not be locked for a single-assignment write; it may be missing or excluded by a global scope.',
            $modelClass,
            (string) $key,
        ));
    }
}
