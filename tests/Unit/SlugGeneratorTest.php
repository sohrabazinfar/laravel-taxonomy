<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Support\SlugGenerator;

function slugGenerator(): SlugGenerator
{
    return new SlugGenerator;
}

it('generates a slug from a name using the resolved language', function () {
    expect(slugGenerator()->fromName('Hello World', 'en'))->toBe('hello-world');
});

it('returns an empty slug when nothing sluggable remains', function () {
    expect(slugGenerator()->fromName('!!!', 'en'))->toBe('');
});

it('preserves multilingual unicode letters and digits', function (string $input, string $expected) {
    expect(slugGenerator()->fromName($input, 'fa'))->toBe($expected);
})->with([
    'persian' => ['گردشگری ایران', 'گردشگری-ایران'],
    'persian digits' => ['سفر به ایران ۱۴۰۵', 'سفر-به-ایران-۱۴۰۵'],
    'arabic' => ['السياحة في إيران', 'السياحة-في-إيران'],
    'arabic hamza' => ['أخبار إيران', 'أخبار-إيران'],
    'hebrew' => ['תיירות באיראן', 'תיירות-באיראן'],
    'cyrillic' => ['Новости России', 'новости-россии'],
    'latin uppercase' => ['Hello World', 'hello-world'],
    'mixed latin digits and persian' => ['سفر به ایران 2026', 'سفر-به-ایران-2026'],
    'mixed scripts' => ['Hello گردشگری ۱۴۰۵', 'hello-گردشگری-۱۴۰۵'],
    'indic marks' => ['हिन्दी भाषा', 'हिन्दी-भाषा'],
]);

it('preserves persian and arabic character variants without unifying them', function () {
    $arabic = "\u{0643}\u{062A}\u{0627}\u{0628} \u{0639}\u{0644}\u{064A}";
    $persian = "\u{06A9}\u{062A}\u{0627}\u{0628} \u{0639}\u{0644}\u{06CC}";

    expect(slugGenerator()->fromName($arabic, 'ar'))->toBe("\u{0643}\u{062A}\u{0627}\u{0628}-\u{0639}\u{0644}\u{064A}")
        ->and(slugGenerator()->fromName($persian, 'fa'))->toBe("\u{06A9}\u{062A}\u{0627}\u{0628}-\u{0639}\u{0644}\u{06CC}");
});

it('handles persian half-space and zero-width characters as separators', function () {
    expect(slugGenerator()->fromName("می\u{200C}رود", 'fa'))->toBe('می-رود')
        ->and(slugGenerator()->fromName("سفر به ایران\u{200C}", 'fa'))->toBe('سفر-به-ایران')
        ->and(slugGenerator()->fromName("foo\u{200B}bar", 'en'))->toBe('foo-bar')
        ->and(slugGenerator()->fromName("foo\u{200D}bar", 'en'))->toBe('foo-bar')
        ->and(slugGenerator()->fromName("\u{FEFF}Hello", 'en'))->toBe('hello');
});

it('removes arabic and hebrew diacritics while preserving base letters', function () {
    expect(slugGenerator()->fromName('أَخْبَارُ إِيرَان', 'ar'))->toBe('أخبار-إيران')
        ->and(slugGenerator()->fromName('مُحَمَّد', 'ar'))->toBe('محمد')
        ->and(slugGenerator()->fromName('שָׁלוֹם עוֹלָם', 'he'))->toBe('שלום-עולם');
});

it('normalizes decomposed unicode input with nfc normalization', function () {
    expect(slugGenerator()->fromName("Cafe\u{0301}", 'fr'))->toBe('café')
        ->and(slugGenerator()->fromName("ا\u{0654}خبار", 'ar'))->toBe('أخبار');
});

it('collapses repeated whitespace and punctuation into single hyphens', function () {
    expect(slugGenerator()->fromName('  Hello,   World!!!  ', 'en'))->toBe('hello-world')
        ->and(slugGenerator()->fromName('слово---слово', 'ru'))->toBe('слово-слово')
        ->and(slugGenerator()->fromName('سفر...به ایران', 'fa'))->toBe('سفر-به-ایران');
});

it('preserves native and latin decimal digits', function () {
    expect(slugGenerator()->fromName('سال ۲۰۲۶ و 2026', 'fa'))->toBe('سال-۲۰۲۶-و-2026')
        ->and(slugGenerator()->fromName('عام ٢٠٢٦', 'ar'))->toBe('عام-٢٠٢٦')
        ->and(slugGenerator()->fromName('2026-news', 'en'))->toBe('2026-news');
});

it('returns an empty slug predictably for invalid input', function (string $input) {
    expect(slugGenerator()->fromName($input, 'en'))->toBe('');
})->with([
    'punctuation only' => ['!!!...???'],
    'arabic diacritics only' => ["\u{064E}\u{064F}\u{0651}"],
    'zero width only' => ["\u{200B}\u{200C}\u{200D}\u{FEFF}"],
    'invalid utf8' => ["\xFF\xFE"],
    'empty' => [''],
]);

it('normalizes manual slugs with the same unicode rules', function () {
    expect(slugGenerator()->normalizeManual('  GARDEN  ', 'en'))->toBe('garden')
        ->and(slugGenerator()->normalizeManual('НОВОСТИ', 'ru'))->toBe('новости')
        ->and(slugGenerator()->normalizeManual('أَخبار', 'ar'))->toBe('أخبار')
        ->and(slugGenerator()->normalizeManual("سلام\u{200C}دنیا", 'fa'))->toBe('سلام-دنیا')
        ->and(slugGenerator()->normalizeManual('Custom Slug', 'en'))->toBe('custom slug')
        ->and(slugGenerator()->normalizeManual("\xFF", 'en'))->toBe('');
});

it('accepts valid manual slugs', function (string $slug) {
    expect(slugGenerator()->isValidManual($slug))->toBeTrue();
})->with([
    'news', 'news-2', 'a', '2026-news',
    'گردشگری-ایران', 'أخبار-إيران', 'תיירות-באיראן', 'новости-россии',
    'हिन्दी-भाषा', 'سفر-به-ایران-2026',
]);

it('rejects invalid manual slugs', function (string $slug) {
    expect(slugGenerator()->isValidManual($slug))->toBeFalse();
})->with([
    'News', 'news_2', '-news', 'news-', 'news--2', 'news 2', '',
    'НОВОСТИ', 'Custom-Slug', '!!!', 'گردشگری ایران',
]);

it('caps generated slugs at the database column length without splitting characters', function () {
    $fourByte = str_repeat("\u{10400}", 300);
    $slug = slugGenerator()->fromName($fourByte, 'en');

    expect(mb_strlen($slug, 'UTF-8'))->toBe(255)
        ->and(mb_check_encoding($slug, 'UTF-8'))->toBeTrue()
        ->and(strlen($slug))->toBe(255 * 4);
});

it('fits duplicate suffixes within the maximum length', function () {
    $base = str_repeat('گردشگری', 40);
    $base = slugGenerator()->fromName($base, 'fa');

    $suffixTwo = slugGenerator()->withSuffix($base, 2);
    $suffixTen = slugGenerator()->withSuffix($base, 10);

    expect(mb_strlen($suffixTwo, 'UTF-8'))->toBe(255)
        ->and(str_ends_with($suffixTwo, '-2'))->toBeTrue()
        ->and(mb_strlen($suffixTen, 'UTF-8'))->toBe(255)
        ->and(str_ends_with($suffixTen, '-10'))->toBeTrue();
});

it('does not create double hyphens when a max-length suffix truncation lands on a hyphen', function () {
    $base = str_repeat('aaaaaaaaaa-', 23).'aa';
    $candidate = slugGenerator()->withSuffix($base, 2);

    expect(mb_strlen($candidate, 'UTF-8'))->toBe(254)
        ->and(str_ends_with($candidate, '-2'))->toBeTrue()
        ->and(str_contains($candidate, '--'))->toBeFalse()
        ->and(slugGenerator()->isValidManual($candidate))->toBeTrue();
});

it('rejects manual slugs longer than the maximum length', function () {
    expect(slugGenerator()->isValidManual(str_repeat('a', 256)))->toBeFalse()
        ->and(slugGenerator()->isValidManual(str_repeat('a', 255)))->toBeTrue();
});
