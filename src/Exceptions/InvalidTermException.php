<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Exceptions;

use InvalidArgumentException;

final class InvalidTermException extends InvalidArgumentException
{
    /**
     * @param  array<string, list<string>>  $errors
     */
    public static function withErrors(array $errors): self
    {
        $messages = [];

        foreach ($errors as $field => $fieldMessages) {
            $messages[] = sprintf('%s: %s', $field, implode(' ', $fieldMessages));
        }

        return new self('Invalid term data. '.implode(' | ', $messages));
    }

    /**
     * @param  list<string>  $fields
     */
    public static function immutableFields(array $fields): self
    {
        return new self(sprintf(
            'The following term fields cannot be changed after creation: [%s].',
            implode(', ', $fields),
        ));
    }

    /**
     * @param  list<string>  $fields
     */
    public static function unsupportedFields(array $fields): self
    {
        return new self(sprintf(
            'The following term fields cannot be set in this phase: [%s].',
            implode(', ', $fields),
        ));
    }

    /**
     * @param  list<string>  $fields
     */
    public static function unknownFields(array $fields): self
    {
        return new self(sprintf(
            'The following term fields are not recognised: [%s].',
            implode(', ', $fields),
        ));
    }
}
