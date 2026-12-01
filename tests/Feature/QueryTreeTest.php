<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Exceptions\HierarchyNotSupportedException;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidQueryException;
use SohrabAzinfar\Taxonomy\Exceptions\TermNotFoundException;
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;
use SohrabAzinfar\Taxonomy\Models\Term;

/**
 * @return array{root: Term, childA: Term, childB: Term, grandchild: Term}
 */
function treeFixture(): array
{
    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $childA = termService()->create(termPayload(['name' => 'Child A', 'slug' => 'child-a', 'parent_id' => $root->getKey()]));
    $childB = termService()->create(termPayload(['name' => 'Child B', 'slug' => 'child-b', 'parent_id' => $root->getKey()]));
    $grandchild = termService()->create(termPayload(['name' => 'Grandchild', 'slug' => 'grandchild', 'parent_id' => $childA->getKey()]));

    return ['root' => $root, 'childA' => $childA, 'childB' => $childB, 'grandchild' => $grandchild];
}

it('requires taxonomy context for roots', function () {
    Taxonomy::terms()->roots()->get();
})->throws(InvalidQueryException::class, 'requires a taxonomy context');

it('rejects roots for a flat taxonomy', function () {
    config()->set('taxonomy.taxonomies.tag', []);

    Taxonomy::terms('tag')->roots()->get();
})->throws(HierarchyNotSupportedException::class, 'tag');

it('returns roots ordered by position then id', function () {
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second', 'position' => 3]));
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first', 'position' => 1]));

    expect(Taxonomy::terms('category')->roots()->pluck('id')->all())->toBe([$first->getKey(), $second->getKey()]);
});

it('returns children ordered by position then id', function () {
    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second', 'parent_id' => $root->getKey(), 'position' => 4]));
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first', 'parent_id' => $root->getKey(), 'position' => 2]));

    expect(Taxonomy::terms('category')->childrenOf($root)->pluck('id')->all())->toBe([$first->getKey(), $second->getKey()])
        ->and(Taxonomy::terms('category')->childrenOf($root->getKey())->pluck('id')->all())->toBe([$first->getKey(), $second->getKey()]);
});

it('returns ancestors from root to parent in traversal order', function () {
    $fixture = treeFixture();

    expect(Taxonomy::terms('category')->ancestorsOf($fixture['grandchild'])->pluck('id')->all())
        ->toBe([$fixture['root']->getKey(), $fixture['childA']->getKey()]);
});

it('returns descendants in depth first order', function () {
    $fixture = treeFixture();

    expect(Taxonomy::terms('category')->descendantsOf($fixture['root'])->pluck('id')->all())
        ->toBe([
            $fixture['childA']->getKey(),
            $fixture['grandchild']->getKey(),
            $fixture['childB']->getKey(),
        ]);
});

it('returns an empty result when a term has no ancestors or descendants', function () {
    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));

    expect(Taxonomy::terms('category')->ancestorsOf($root)->get())->toBeEmpty()
        ->and(Taxonomy::terms('category')->descendantsOf($root)->get())->toBeEmpty();
});

it('rejects a taxonomy mismatch in tree helpers', function () {
    config()->set('taxonomy.taxonomies.tag', []);

    $category = termService()->create(termPayload());
    $tag = termService()->create(termPayload(['taxonomy' => 'tag', 'name' => 'Tag', 'slug' => 'tag']));

    Taxonomy::terms('category')->childrenOf($tag)->get();
})->throws(InvalidQueryException::class, 'cannot mix taxonomy');

it('rejects a language mismatch in tree helpers', function () {
    config()->set('taxonomy.languages', ['en', 'fa']);

    $english = termService()->create(termPayload());
    $persian = termService()->create(termPayload(['language' => 'fa', 'name' => 'Khabar', 'slug' => 'khabar']));

    Taxonomy::terms('category')->whereLanguage('en')->childrenOf($persian)->get();
})->throws(InvalidQueryException::class, 'cannot mix language');

it('scopes tree helpers to the target taxonomy and language', function () {
    config()->set('taxonomy.languages', ['en', 'fa']);

    $englishRoot = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $englishChild = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $englishRoot->getKey()]));

    $persianRoot = termService()->create(termPayload(['language' => 'fa', 'name' => 'Rishe', 'slug' => 'rishe']));
    termService()->create(termPayload(['language' => 'fa', 'name' => 'Farzand', 'slug' => 'farzand', 'parent_id' => $persianRoot->getKey()]));

    expect(Taxonomy::terms()->childrenOf($englishRoot)->pluck('id')->all())->toBe([$englishChild->getKey()]);
});

it('rejects an unknown target term', function () {
    Taxonomy::terms('category')->childrenOf(999)->get();
})->throws(TermNotFoundException::class, '999');

it('keeps pagination working for tree helpers', function () {
    $fixture = treeFixture();

    $page = Taxonomy::terms('category')->descendantsOf($fixture['root'])->paginate(2, ['*'], 'page', 2);

    expect($page->total())->toBe(3)
        ->and($page->perPage())->toBe(2)
        ->and($page->items())->toHaveCount(1)
        ->and($page->items()[0]->is($fixture['childB']))->toBeTrue();
});
