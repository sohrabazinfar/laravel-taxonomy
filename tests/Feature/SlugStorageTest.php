<?php

declare(strict_types=1);

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidTermException;
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;
use SohrabAzinfar\Taxonomy\Models\Term;

function maxLengthSlugName(string $unit, int $length = 255): string
{
    $unitLength = mb_strlen($unit, 'UTF-8');
    $repetitions = intdiv($length, $unitLength) + 1;

    return mb_substr(str_repeat($unit, $repetitions), 0, $length, 'UTF-8');
}

it('stores maximum-length multilingual and four-byte slugs without overflow or truncation', function (string $unit, bool $fourByte = false) {
    $name = maxLengthSlugName($unit);
    $payload = termPayload(['name' => $name]);
    unset($payload['slug']);

    expect(mb_strlen($name, 'UTF-8'))->toBe(255);

    $first = termService()->create($payload);
    $first->refresh();

    expect(mb_strlen($first->slug, 'UTF-8'))->toBe(255)
        ->and($first->slug)->toBe($first->fresh()->slug)
        ->and(mb_check_encoding($first->slug, 'UTF-8'))->toBeTrue();

    if ($fourByte) {
        expect(strlen($first->slug))->toBe(255 * 4);
    }

    $second = termService()->create($payload);
    $third = termService()->create($payload);

    expect(mb_strlen($second->slug, 'UTF-8'))->toBe(255)
        ->and(str_ends_with($second->slug, '-2'))->toBeTrue()
        ->and($second->slug)->toBe($second->fresh()->slug)
        ->and(mb_strlen($third->slug, 'UTF-8'))->toBe(255)
        ->and(str_ends_with($third->slug, '-3'))->toBeTrue()
        ->and(Term::query()->count())->toBe(3);
})->with([
    'persian' => ['گردشگری'],
    'arabic' => ['السياحة'],
    'hebrew' => ['תיירות'],
    'cyrillic' => ['Новости'],
    'mixed' => ['Helloگردشگری۱۴۰۵'],
    'four-byte deseret' => ["\u{10400}", true],
    'four-byte cjk' => ["\u{20000}", true],
]);

it('keeps duplicate suffixes within the maximum length for high duplicate counts', function () {
    $name = maxLengthSlugName('گردشگری');
    $payload = termPayload(['name' => $name]);
    unset($payload['slug']);
    $slugs = [];

    for ($index = 0; $index < 10; $index++) {
        $term = termService()->create($payload);
        $term->refresh();
        $slugs[] = $term->slug;

        expect(mb_strlen($term->slug, 'UTF-8'))->toBeLessThanOrEqual(255)
            ->and($term->slug)->toBe($term->fresh()->slug);
    }

    expect(array_unique($slugs))->toHaveCount(10)
        ->and(mb_strlen($slugs[0], 'UTF-8'))->toBe(255)
        ->and(mb_strlen($slugs[9], 'UTF-8'))->toBe(255)
        ->and(str_ends_with($slugs[9], '-10'))->toBeTrue();
});

it('avoids double hyphens when a max-length duplicate suffix truncates at a hyphen boundary', function () {
    $name = str_repeat('aaaaaaaaaa-', 23).'aa';
    $payload = termPayload(['name' => $name]);
    unset($payload['slug']);

    $first = termService()->create($payload);
    $second = termService()->create($payload);

    expect(mb_strlen($first->slug, 'UTF-8'))->toBe(255)
        ->and(mb_strlen($second->slug, 'UTF-8'))->toBe(254)
        ->and(str_ends_with($second->slug, '-2'))->toBeTrue()
        ->and(str_contains($second->slug, '--'))->toBeFalse();
});

it('accepts maximum-length manual slugs', function () {
    $slug = maxLengthSlugName('گردشگری');

    $term = termService()->create(termPayload(['name' => 'Manual Max', 'slug' => $slug]));
    $term->refresh();

    expect($term->slug)->toBe($slug)
        ->and(mb_strlen($term->slug, 'UTF-8'))->toBe(255);
});

it('rejects manual slugs longer than the maximum length', function () {
    $slug = maxLengthSlugName('گردشگری');

    termService()->create(termPayload(['name' => 'Manual Too Long', 'slug' => $slug.'ا']));
})->throws(InvalidTermException::class, 'slug');

it('keeps distinct unicode slugs unique regardless of database collation', function () {
    $arabic = termService()->create(termPayload(['name' => 'Arabic', 'slug' => 'كتاب']));
    $persian = termService()->create(termPayload(['name' => 'Persian', 'slug' => 'کتاب']));

    expect($arabic->slug)->toBe('كتاب')
        ->and($persian->slug)->toBe('کتاب')
        ->and($arabic->slug_key === $persian->slug_key)->toBeFalse()
        ->and(Taxonomy::terms('category')->whereSlug('كتاب')->pluck('id')->all())->toBe([$arabic->id])
        ->and(Taxonomy::terms('category')->whereSlug('کتاب')->pluck('id')->all())->toBe([$persian->id]);

    $plainPayload = termPayload(['name' => 'Cafe']);
    unset($plainPayload['slug']);
    $plain = termService()->create($plainPayload);

    $accentedPayload = termPayload(['name' => 'Café']);
    unset($accentedPayload['slug']);
    $accented = termService()->create($accentedPayload);

    $duplicatePayload = termPayload(['name' => 'Café']);
    unset($duplicatePayload['slug']);
    $duplicate = termService()->create($duplicatePayload);

    expect($plain->slug)->toBe('cafe')
        ->and($accented->slug)->toBe('café')
        ->and($duplicate->slug)->toBe('café-2')
        ->and($plain->slug_key === $accented->slug_key)->toBeFalse();
});

it('reserves unicode slugs of soft-deleted terms within the taxonomy and language scope', function () {
    config()->set('taxonomy.languages', ['en', 'fa']);
    config()->set('taxonomy.taxonomies.category.languages', ['*']);

    $payload = termPayload(['language' => 'fa', 'name' => 'گردشگری ایران']);
    unset($payload['slug']);

    $term = termService()->create($payload);
    $term->delete();

    $second = termService()->create($payload);

    expect($term->slug)->toBe('گردشگری-ایران')
        ->and($second->slug)->toBe('گردشگری-ایران-2');

    $englishPayload = termPayload(['language' => 'en', 'slug' => 'گردشگری-ایران']);
    $english = termService()->create($englishPayload);

    expect($english->slug)->toBe('گردشگری-ایران')
        ->and($english->slug_key === $term->slug_key)->toBeFalse();
});

it('generates encoded urls and resolves unicode slug route bindings', function () {
    Route::middleware(SubstituteBindings::class)->get('/taxonomy-unicode/{term:slug}', function (Term $term): string {
        return $term->slug;
    })->name('taxonomy-unicode.show');

    $payload = termPayload(['name' => 'گردشگری ایران']);
    unset($payload['slug']);

    $term = termService()->create($payload);
    $url = route('taxonomy-unicode.show', ['term' => $term->slug]);
    $path = parse_url($url, PHP_URL_PATH);

    expect(rawurldecode((string) $path))->toBe('/taxonomy-unicode/'.$term->slug);

    $kernel = app(Kernel::class);

    $response = $kernel->handle(Request::create($url, 'GET'));
    expect($response->getStatusCode())->toBe(200)
        ->and($response->getContent())->toContain($term->slug);

    $encodedResponse = $kernel->handle(Request::create('/taxonomy-unicode/'.rawurlencode($term->slug), 'GET'));
    expect($encodedResponse->getStatusCode())->toBe(200)
        ->and($encodedResponse->getContent())->toContain($term->slug);
});
