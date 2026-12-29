<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Support;

use Normalizer;

final class SlugGenerator
{
    public const PATTERN = '/^[\p{L}\p{N}\p{M}]+(?:-[\p{L}\p{N}\p{M}]+)*$/u';

    public const MAX_LENGTH = 255;

    private const ARABIC_DIACRITICS = '/[\x{0640}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u';

    private const HEBREW_DIACRITICS = '/[\x{0591}-\x{05BD}\x{05BF}\x{05C1}-\x{05C2}\x{05C4}-\x{05C5}\x{05C7}]/u';

    private const COMBINING_DIACRITICS = '/[\x{0300}-\x{036F}\x{1AB0}-\x{1AFF}\x{1DC0}-\x{1DFF}\x{20D0}-\x{20FF}\x{FE20}-\x{FE2F}]/u';

    private const ZERO_WIDTH_CHARACTERS = '/[\x{200B}-\x{200D}\x{2060}\x{FEFF}]/u';

    public function fromName(string $name, string $language): string
    {
        $normalized = $this->normalizeUnicode($name);

        if ($normalized === null) {
            return '';
        }

        $slug = preg_replace(
            '/[^\p{L}\p{N}\p{M}]+/u',
            '-',
            mb_strtolower($normalized, 'UTF-8'),
        ) ?? '';

        $slug = trim($slug, '-');
        $slug = mb_substr($slug, 0, self::MAX_LENGTH, 'UTF-8');

        return rtrim($slug, '-');
    }

    public function withSuffix(string $base, int $suffix): string
    {
        $suffixPart = '-'.$suffix;
        $available = max(0, self::MAX_LENGTH - mb_strlen($suffixPart, 'UTF-8'));
        $prefix = rtrim(mb_substr($base, 0, $available, 'UTF-8'), '-');

        $candidate = $prefix === ''
            ? ltrim($suffixPart, '-')
            : $prefix.$suffixPart;

        return mb_substr($candidate, 0, self::MAX_LENGTH, 'UTF-8');
    }

    public function normalizeManual(string $slug, string $language = ''): string
    {
        $normalized = $this->normalizeUnicode($slug);

        if ($normalized === null) {
            return '';
        }

        return mb_strtolower(trim($normalized), 'UTF-8');
    }

    public function isValidManual(string $slug): bool
    {
        if ($slug === '' || mb_strlen($slug, 'UTF-8') > self::MAX_LENGTH || preg_match(self::PATTERN, $slug) !== 1) {
            return false;
        }

        return mb_strtolower($slug, 'UTF-8') === $slug;
    }

    private function normalizeUnicode(string $value): ?string
    {
        if ($value === '') {
            return '';
        }

        if (! mb_check_encoding($value, 'UTF-8')) {
            return null;
        }

        $normalized = Normalizer::normalize($value, Normalizer::FORM_C);

        if ($normalized === false) {
            return null;
        }

        $normalized = preg_replace(self::ARABIC_DIACRITICS, '', $normalized) ?? '';
        $normalized = preg_replace(self::HEBREW_DIACRITICS, '', $normalized) ?? '';
        $normalized = preg_replace(self::COMBINING_DIACRITICS, '', $normalized) ?? '';
        $normalized = preg_replace(self::ZERO_WIDTH_CHARACTERS, '-', $normalized) ?? '';
        $normalized = preg_replace('/\p{Cf}+/u', '', $normalized) ?? '';

        return $normalized;
    }
}
