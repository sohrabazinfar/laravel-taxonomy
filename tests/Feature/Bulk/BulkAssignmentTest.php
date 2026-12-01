<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Events\TermAttached;
use SohrabAzinfar\Taxonomy\Events\TermDetached;
use SohrabAzinfar\Taxonomy\Exceptions\AssignmentNotAllowedException;
use SohrabAzinfar\Taxonomy\Exceptions\SingleAssignmentViolationException;
use SohrabAzinfar\Taxonomy\Tests\Support\Models\PlainModel;
use SohrabAzinfar\Taxonomy\Tests\Support\Models\Post;

beforeEach(function () {
    config()->set('taxonomy.taxonomies.single', [
        'assignment' => 'single',
    ]);

    config()->set('taxonomy.taxonomies.tag', [
        'assignment' => 'multiple',
    ]);
});

it('attaches many terms and reports only new assignments', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    expect(bulkService()->attachMany($post, [$first, $second, $first]))->toBe(2)
        ->and(bulkService()->attachMany($post, [$first, $second]))->toBe(0)
        ->and($post->termsOf('category')->count())->toBe(2);
});

it('detaches many terms and reports only removed assignments', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    $post->attachTerm($first);
    $post->attachTerm($second);

    expect(bulkService()->detachMany($post, [$first]))->toBe(1)
        ->and(bulkService()->detachMany($post, [$first, $second]))->toBe(1)
        ->and($post->termsOf('category')->count())->toBe(0);
});

it('emits assignment events only for real changes', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    $attached = recordTaxonomyEvents([TermAttached::class]);
    $detached = recordTaxonomyEvents([TermDetached::class]);

    bulkService()->attachMany($post, [$first, $second]);
    bulkService()->attachMany($post, [$first, $second]);

    expect($attached)->toHaveCount(2)
        ->and($detached)->toHaveCount(0);

    bulkService()->detachMany($post, [$first]);
    bulkService()->detachMany($post, [$first]);

    expect($attached)->toHaveCount(2)
        ->and($detached)->toHaveCount(1);
});

it('rejects an ineligible model', function () {
    $plain = PlainModel::query()->create(['title' => 'Plain']);
    $term = termService()->create(termPayload());

    expect(fn () => bulkService()->attachMany($plain, [$term]))
        ->toThrow(AssignmentNotAllowedException::class);
});

it('leaves the first attachment applied in a non-atomic single assignment batch', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $first = termService()->create(termPayload(['taxonomy' => 'single', 'name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['taxonomy' => 'single', 'name' => 'Second', 'slug' => 'second']));

    expect(fn () => bulkService()->attachMany($post, [$first, $second]))
        ->toThrow(SingleAssignmentViolationException::class);

    expect($post->termsOf('single')->count())->toBe(1);
});

it('rolls back the whole attachment batch in atomic mode', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $first = termService()->create(termPayload(['taxonomy' => 'single', 'name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['taxonomy' => 'single', 'name' => 'Second', 'slug' => 'second']));

    $attached = recordTaxonomyEvents([TermAttached::class]);

    expect(fn () => bulkService()->attachMany($post, [$first, $second], atomic: true))
        ->toThrow(SingleAssignmentViolationException::class);

    expect($post->termsOf('single')->count())->toBe(0)
        ->and($attached)->toHaveCount(0);
});
