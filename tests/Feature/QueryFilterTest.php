<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Enums\TermStatus;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidTermException;
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;

it('filters by language without validating it against the taxonomy', function () {
    config()->set('taxonomy.languages', ['en', 'fa']);

    termService()->create(termPayload(['name' => 'News', 'slug' => 'news']));
    termService()->create(termPayload(['language' => 'fa', 'name' => 'Khabar', 'slug' => 'khabar']));

    expect(Taxonomy::terms('category')->whereLanguage('fa')->get())->toHaveCount(1)
        ->and(Taxonomy::terms('category')->whereLanguage('de')->get())->toBeEmpty();
});

it('filters by status using the enum and the raw value', function () {
    termService()->create(termPayload(['name' => 'Draft', 'slug' => 'draft']));
    termService()->create(termPayload(['name' => 'Published', 'slug' => 'published', 'status' => 'published']));

    expect(Taxonomy::terms('category')->whereStatus(TermStatus::Published)->get())->toHaveCount(1)
        ->and(Taxonomy::terms('category')->whereStatus('draft')->get())->toHaveCount(1)
        ->and(Taxonomy::terms('category')->published()->get())->toHaveCount(1)
        ->and(Taxonomy::terms('category')->draft()->get())->toHaveCount(1)
        ->and(Taxonomy::terms('category')->archived()->get())->toBeEmpty();
});

it('rejects an unsupported status filter', function () {
    Taxonomy::terms('category')->whereStatus('bogus')->get();
})->throws(InvalidTermException::class, 'bogus');

it('filters by exact name and slug', function () {
    termService()->create(termPayload(['name' => 'News', 'slug' => 'news']));
    termService()->create(termPayload(['name' => 'Blog', 'slug' => 'blog']));

    expect(Taxonomy::terms('category')->whereName('News')->get())->toHaveCount(1)
        ->and(Taxonomy::terms('category')->whereSlug('blog')->get())->toHaveCount(1)
        ->and(Taxonomy::terms('category')->whereName('News')->whereSlug('blog')->get())->toBeEmpty();
});

it('filters by parent and by root', function () {
    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));

    expect(Taxonomy::terms('category')->whereParent($root)->pluck('id')->all())->toBe([$child->getKey()])
        ->and(Taxonomy::terms('category')->whereParent($root->getKey())->pluck('id')->all())->toBe([$child->getKey()])
        ->and(Taxonomy::terms('category')->whereParent(null)->pluck('id')->all())->toBe([$root->getKey()]);
});

it('composes multiple filters predictably', function () {
    config()->set('taxonomy.languages', ['en', 'fa']);

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $persianRoot = termService()->create(termPayload(['language' => 'fa', 'name' => 'Rishe', 'slug' => 'rishe']));

    termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey(), 'status' => 'published']));
    termService()->create(termPayload(['language' => 'fa', 'name' => 'Farzand', 'slug' => 'farzand', 'parent_id' => $persianRoot->getKey(), 'status' => 'published']));
    termService()->create(termPayload(['name' => 'Draft child', 'slug' => 'draft-child', 'parent_id' => $root->getKey()]));

    $results = Taxonomy::terms('category')
        ->whereLanguage('en')
        ->whereStatus(TermStatus::Published)
        ->whereParent($root)
        ->get();

    expect($results)->toHaveCount(1)
        ->and($results->first()?->slug)->toBe('child');
});

it('excludes soft deleted terms by default and exposes trashed variants', function () {
    $active = termService()->create(termPayload(['name' => 'Active', 'slug' => 'active']));
    $trashed = termService()->create(termPayload(['name' => 'Trashed', 'slug' => 'trashed']));

    deletionService()->delete($trashed);

    expect(Taxonomy::terms('category')->pluck('id')->all())->toBe([$active->getKey()])
        ->and(Taxonomy::terms('category')->withTrashed()->get())->toHaveCount(2)
        ->and(Taxonomy::terms('category')->onlyTrashed()->pluck('id')->all())->toBe([$trashed->getKey()]);
});

it('applies ordering only when requested', function () {
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second', 'position' => 5]));
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first', 'position' => 1]));

    expect(Taxonomy::terms('category')->getQuery()->orders)->toBeNull()
        ->and(Taxonomy::terms('category')->ordered()->pluck('id')->all())->toBe([$first->getKey(), $second->getKey()])
        ->and(Taxonomy::terms('category')->orderBy('name')->pluck('id')->all())->toBe([$first->getKey(), $second->getKey()]);
});
