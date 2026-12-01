<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Support;

use Illuminate\Support\Str;

final class SlugGenerator
{
    public const PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public function fromName(string $name, string $language): string
    {
        return Str::slug($name, '-', $language);
    }

    public function isValidManual(string $slug): bool
    {
        return preg_match(self::PATTERN, $slug) === 1;
    }
}
