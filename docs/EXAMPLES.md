# Examples

> **Illustrative code.** The snippets in this document are practical, but they are not executed by the package test suite. They assume that the referenced application models and tables (`posts`, `products`) already exist and that the models use the package trait where assignments are shown. Adapt namespaces and columns to your application.

## 1. Configure a category tree and a flat tag list

```php
// config/taxonomy.php
return [
    'default_language' => 'en',
    'languages' => ['en', 'fa'],

    'taxonomies' => [
        'category' => [
            'hierarchical' => true,
            'assignment' => 'multiple',
            'models' => [App\Models\Post::class],
            'languages' => ['*'],
            'slug' => ['generate' => true],
            'unique' => ['name' => false, 'slug' => true],
            'deletion' => ['children' => 'restrict'],
        ],
        'tag' => [
            'hierarchical' => false,
            'assignment' => 'multiple',
            'models' => [],
            'languages' => ['*'],
            'slug' => ['generate' => true],
            'unique' => ['name' => true, 'slug' => true],
            'deletion' => ['children' => 'restrict'],
        ],
    ],

    'cache' => ['enabled' => true, 'ttl' => 600],
];
```

`models` restricts `category` assignments to `Post`. An empty `models` list, as used by `tag`, allows every model that implements the contract.

## 2. Build a category tree

```php
use SohrabAzinfar\Taxonomy\Services\TermHierarchyService;
use SohrabAzinfar\Taxonomy\Services\TermService;

$terms = app(TermService::class);
$hierarchy = app(TermHierarchyService::class);

$news = $terms->create([
    'taxonomy' => 'category',
    'name' => 'News',
    'slug' => 'news',
    'status' => 'published',
]);

$world = $terms->create([
    'taxonomy' => 'category',
    'name' => 'World',
    'parent_id' => $news->getKey(),
    'status' => 'published',
]);

$politics = $terms->create([
    'taxonomy' => 'category',
    'name' => 'Politics',
    'parent_id' => $news->getKey(),
    'status' => 'draft',
]);

// Put Politics before World.
$hierarchy->reorder('category', 'en', $news->getKey(), [$politics->getKey(), $world->getKey()]);

// Move Politics to the root level.
$hierarchy->move($politics, null);

// Inspect the tree.
$roots = $hierarchy->roots('category', 'en');
$crumbs = $hierarchy->breadcrumbs($world);       // [News, World]
$depth = $hierarchy->depth($world);              // 1
```

Slugs are generated from names when omitted. Generated duplicates receive numeric suffixes; manually supplied duplicates raise `DuplicateSlugException` while slug uniqueness is enabled.

## 3. Assign Terms to a Post

```php
use App\Models\Post;
use SohrabAzinfar\Taxonomy\Services\TermService;

$terms = app(TermService::class);

$post = Post::query()->create(['title' => 'A headline']);

$news = $terms->findOrFail(1);      // example identifiers
$world = $terms->findOrFail(2);

$post->attachTerm($news);           // true
$post->attachTerm($news);           // false, already assigned

$post->syncTerms([$news, $world]);  // replaces the assignments of the represented taxonomies
$post->syncTermsOf('tag', []);      // detaches only tags

$post->hasTerm($news);              // true
$post->terms()->get();              // assigned Terms
$post->termsOf('category')->get();  // assigned category Terms
```

With `assignment => 'single'`, a second, different Term from the same taxonomy raises `SingleAssignmentViolationException`.

## 4. Query published roots with pagination

```php
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;

$page = Taxonomy::terms('category')
    ->whereLanguage('en')
    ->published()
    ->roots()
    ->paginate(20);

foreach ($page as $term) {
    echo $term->name;
}
```

General queries are unordered until ordered. `roots()` and the other tree helpers impose `position`, `id` ordering. Use `paginate()` or `simplePaginate()` with tree ordering, not `cursorPaginate()`.

## 5. Search Terms by name and metadata

```php
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;

$matches = Taxonomy::terms('category')
    ->whereLanguage('en')
    ->whereName('World')
    ->first();

$blueTerms = Taxonomy::terms('category')
    ->whereMeta('color', 'blue')
    ->get();
```

Metadata filters accept strings, integers, finite floats, and `null`. Booleans and arrays are rejected to avoid engine-dependent JSON comparisons.

## 6. Store product attributes in metadata

```php
use App\Models\Product;
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;
use SohrabAzinfar\Taxonomy\Services\TermService;

$terms = app(TermService::class);

$product = Product::query()->create(['name' => 'Desk lamp']);

$term = $terms->create([
    'taxonomy' => 'tag',
    'name' => 'Lighting',
    'meta' => [
        'specs' => ['wattage' => 9, 'color' => 'white'],
        'featured' => true,
        'aliases' => ['lamp', 'light'],
    ],
]);

$product->attachTerm($term);

$term = Taxonomy::setMeta($term, 'stock', 42);
$stock = Taxonomy::getMeta($term, 'stock');            // 42
$term = Taxonomy::removeMeta($term, 'featured');
$all = Taxonomy::meta($term);                          // remaining keys
```

Metadata values must be JSON compatible: `null`, booleans, integers, finite floats, strings, and arrays of those values. Objects and resources are rejected with `InvalidMetadataException`.

## 7. Publish a batch atomically

```php
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;
use SohrabAzinfar\Taxonomy\Services\TermService;

$terms = app(TermService::class);

$drafts = [
    $terms->create(['taxonomy' => 'category', 'name' => 'Science']),
    $terms->create(['taxonomy' => 'category', 'name' => 'Technology']),
];

$ids = array_map(static fn ($term): int => $term->getKey(), $drafts);

try {
    Taxonomy::publishMany($ids, atomic: true);
} catch (Throwable $exception) {
    // The whole batch rolled back; no post-operation event fired.
}
```

Non-atomic mode is the default: earlier successes stay applied and the first failure propagates.

## 8. React to events and veto an operation

```php
use Illuminate\Support\Facades\Event;
use SohrabAzinfar\Taxonomy\Events\TermCreated;
use SohrabAzinfar\Taxonomy\Events\TermCreating;

Event::listen(TermCreating::class, function (TermCreating $event): void {
    if (($event->attributes['slug'] ?? null) === 'reserved') {
        $event->cancel(); // throws OperationVetoedException
    }
});

Event::listen(TermCreated::class, function (TermCreated $event): void {
    // Post-operation events run after the outermost commit.
    cache()->forget('category-count');
});
```

Application listeners belong to the consuming application. The package ships none.

## 9. Cache hierarchy reads and clear them

```php
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;
use SohrabAzinfar\Taxonomy\Services\TermHierarchyService;

$hierarchy = app(TermHierarchyService::class);

$roots = $hierarchy->roots('category', 'en');  // cached when enabled

// After a direct database write outside the package services:
Taxonomy::clearTaxonomyCache('category');

// After changing the cache store or disabling caching:
Taxonomy::clearCache();
```

Use a shared cache store in multi-server deployments. The default `file` store is per-server.
