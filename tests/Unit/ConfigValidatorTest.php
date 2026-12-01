<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Exceptions\InvalidConfigurationException;
use SohrabAzinfar\Taxonomy\Support\ConfigValidator;

/**
 * @return array<string, mixed>
 */
function validConfig(): array
{
    return [
        'default_language' => 'en',
        'languages' => ['en', 'fa'],
        'taxonomies' => [
            'category' => [
                'hierarchical' => true,
                'assignment' => 'multiple',
                'models' => [],
                'languages' => ['*'],
                'slug' => ['generate' => true],
                'unique' => ['name' => true, 'slug' => true],
                'deletion' => ['children' => 'restrict'],
            ],
        ],
        'cache' => ['enabled' => false, 'ttl' => 3600],
    ];
}

it('accepts the shipped package configuration', function () {
    ConfigValidator::validate(require __DIR__.'/../../config/taxonomy.php');

    expect(true)->toBeTrue();
});

it('accepts a minimal configuration without taxonomies or cache', function () {
    ConfigValidator::validate([
        'default_language' => 'en',
        'languages' => ['en'],
    ]);

    expect(true)->toBeTrue();
});

it('rejects a non-array configuration', function () {
    ConfigValidator::validate('invalid');
})->throws(InvalidConfigurationException::class, 'expected an array');

it('rejects unknown top level keys', function () {
    ConfigValidator::validate([...validConfig(), 'unknown' => true]);
})->throws(InvalidConfigurationException::class, 'unknown key(s) [unknown]');

it('rejects an empty language list', function () {
    ConfigValidator::validate([...validConfig(), 'languages' => []]);
})->throws(InvalidConfigurationException::class, 'taxonomy.languages');

it('rejects duplicate languages', function () {
    ConfigValidator::validate([...validConfig(), 'languages' => ['en', 'en']]);
})->throws(InvalidConfigurationException::class, 'duplicate language code(s) [en]');

it('rejects a default language that is not configured', function () {
    ConfigValidator::validate([...validConfig(), 'default_language' => 'de']);
})->throws(InvalidConfigurationException::class, 'taxonomy.default_language');

it('rejects unknown taxonomy keys', function () {
    $config = validConfig();
    $config['taxonomies']['category']['unknown'] = true;

    ConfigValidator::validate($config);
})->throws(InvalidConfigurationException::class, 'unknown key(s) [unknown]');

it('rejects an invalid assignment mode', function () {
    $config = validConfig();
    $config['taxonomies']['category']['assignment'] = 'many';

    ConfigValidator::validate($config);
})->throws(InvalidConfigurationException::class, 'expected one of [single, multiple]');

it('rejects a non-list model allowlist', function () {
    $config = validConfig();
    $config['taxonomies']['category']['models'] = ['post' => 'App\\Models\\Post'];

    ConfigValidator::validate($config);
})->throws(InvalidConfigurationException::class, 'taxonomy.taxonomies.category.models');

it('rejects a non-string model entry', function () {
    $config = validConfig();
    $config['taxonomies']['category']['models'] = [123];

    ConfigValidator::validate($config);
})->throws(InvalidConfigurationException::class, 'list of non-empty strings');

it('rejects an invalid child deletion policy', function () {
    $config = validConfig();
    $config['taxonomies']['category']['deletion']['children'] = 'ignore';

    ConfigValidator::validate($config);
})->throws(InvalidConfigurationException::class, 'expected one of [restrict, cascade, promote]');

it('rejects a non boolean hierarchical flag', function () {
    $config = validConfig();
    $config['taxonomies']['category']['hierarchical'] = 'yes';

    ConfigValidator::validate($config);
})->throws(InvalidConfigurationException::class, 'taxonomy.taxonomies.category.hierarchical');

it('rejects the wildcard combined with explicit languages', function () {
    $config = validConfig();
    $config['taxonomies']['category']['languages'] = ['*', 'en'];

    ConfigValidator::validate($config);
})->throws(InvalidConfigurationException::class, 'wildcard');

it('rejects a taxonomy language outside the global languages', function () {
    $config = validConfig();
    $config['taxonomies']['category']['languages'] = ['de'];

    ConfigValidator::validate($config);
})->throws(InvalidConfigurationException::class, 'language [de] is not configured');

it('rejects an unknown slug option', function () {
    $config = validConfig();
    $config['taxonomies']['category']['slug']['prefix'] = 'x';

    ConfigValidator::validate($config);
})->throws(InvalidConfigurationException::class, 'taxonomy.taxonomies.category.slug');

it('rejects a non boolean unique name flag', function () {
    $config = validConfig();
    $config['taxonomies']['category']['unique']['name'] = 1;

    ConfigValidator::validate($config);
})->throws(InvalidConfigurationException::class, 'taxonomy.taxonomies.category.unique.name');

it('rejects an unsupported cache option', function () {
    $config = validConfig();
    $config['cache']['store'] = 'redis';

    ConfigValidator::validate($config);
})->throws(InvalidConfigurationException::class, 'unknown key(s) [store]');

it('rejects a negative cache ttl', function () {
    $config = validConfig();
    $config['cache']['ttl'] = -1;

    ConfigValidator::validate($config);
})->throws(InvalidConfigurationException::class, 'taxonomy.cache.ttl');
