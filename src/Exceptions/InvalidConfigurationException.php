<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Exceptions;

use InvalidArgumentException;

final class InvalidConfigurationException extends InvalidArgumentException
{
    public static function expected(string $path, string $expected, mixed $actual): self
    {
        return new self(sprintf(
            'Invalid taxonomy configuration at [%s]: expected %s, got %s.',
            $path,
            $expected,
            get_debug_type($actual),
        ));
    }

    /**
     * @param  list<string>  $allowed
     */
    public static function unexpectedValue(string $path, array $allowed, mixed $actual): self
    {
        return new self(sprintf(
            'Invalid taxonomy configuration at [%s]: expected one of [%s], got %s.',
            $path,
            implode(', ', $allowed),
            is_string($actual) ? '"'.$actual.'"' : get_debug_type($actual),
        ));
    }
}
