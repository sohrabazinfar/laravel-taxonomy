<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Facades\Taxonomy;
use SohrabAzinfar\Taxonomy\Models\Term;

/**
 * @return list<Term>
 */
function paginationTerms(): array
{
    $names = ['Alpha', 'Bravo', 'Charlie', 'Delta', 'Echo'];

    $terms = [];

    foreach ($names as $name) {
        $terms[] = termService()->create(termPayload([
            'name' => $name,
            'slug' => mb_strtolower($name),
        ]));
    }

    return $terms;
}

it('paginates a plainly filtered and explicitly ordered query', function () {
    $terms = paginationTerms();

    $query = fn () => Taxonomy::terms('category')
        ->whereTaxonomy('category')
        ->whereLanguage('en')
        ->orderBy('name');

    $pageOne = $query()->paginate(2, ['*'], 'page', 1);
    $pageTwo = $query()->paginate(2, ['*'], 'page', 2);

    expect($pageOne->total())->toBe(5)
        ->and($pageOne->perPage())->toBe(2)
        ->and($pageOne->getCollection()->pluck('slug')->all())->toBe(['alpha', 'bravo'])
        ->and($pageTwo->total())->toBe(5)
        ->and($pageTwo->perPage())->toBe(2)
        ->and($pageTwo->getCollection()->pluck('slug')->all())->toBe(['charlie', 'delta'])
        ->and($query()->pluck('slug')->all())->toBe(['alpha', 'bravo', 'charlie', 'delta', 'echo'])
        ->and($pageOne->getCollection()->pluck('id')->all())->toBe([$terms[0]->getKey(), $terms[1]->getKey()])
        ->and($pageTwo->getCollection()->pluck('id')->all())->toBe([$terms[2]->getKey(), $terms[3]->getKey()]);
});

it('excludes soft deleted terms from paginated results and totals by default', function () {
    $terms = paginationTerms();

    deletionService()->delete($terms[1]);
    deletionService()->delete($terms[3]);

    $page = Taxonomy::terms('category')->orderBy('name')->paginate(10);

    $ids = $page->getCollection()->pluck('id')->all();

    expect($page->total())->toBe(3)
        ->and($page->getCollection()->pluck('slug')->all())->toBe(['alpha', 'charlie', 'echo'])
        ->and(in_array($terms[1]->getKey(), $ids, true))->toBeFalse()
        ->and(in_array($terms[3]->getKey(), $ids, true))->toBeFalse();
});

it('includes soft deleted terms when paginating with trashed', function () {
    $terms = paginationTerms();

    deletionService()->delete($terms[1]);
    deletionService()->delete($terms[3]);

    $page = Taxonomy::terms('category')->withTrashed()->orderBy('name')->paginate(10);

    $ids = $page->getCollection()->pluck('id')->all();

    expect($page->total())->toBe(5)
        ->and($page->getCollection()->pluck('slug')->all())->toBe(['alpha', 'bravo', 'charlie', 'delta', 'echo'])
        ->and(in_array($terms[1]->getKey(), $ids, true))->toBeTrue()
        ->and(in_array($terms[3]->getKey(), $ids, true))->toBeTrue();
});

it('paginates with simple pagination through the facade', function () {
    paginationTerms();

    $query = fn () => Taxonomy::terms('category')->orderBy('name');

    $pageOne = $query()->simplePaginate(2, ['*'], 'page', 1);
    $pageTwo = $query()->simplePaginate(2, ['*'], 'page', 2);
    $pageThree = $query()->simplePaginate(2, ['*'], 'page', 3);

    expect($pageOne->perPage())->toBe(2)
        ->and($pageOne->getCollection()->pluck('slug')->all())->toBe(['alpha', 'bravo'])
        ->and($pageOne->hasMorePages())->toBeTrue()
        ->and($pageTwo->getCollection()->pluck('slug')->all())->toBe(['charlie', 'delta'])
        ->and($pageTwo->hasMorePages())->toBeTrue()
        ->and($pageThree->getCollection()->pluck('slug')->all())->toBe(['echo'])
        ->and($pageThree->hasMorePages())->toBeFalse()
        ->and($pageThree->currentPage())->toBe(3);
});
