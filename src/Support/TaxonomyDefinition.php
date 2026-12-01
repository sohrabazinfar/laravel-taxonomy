<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Support;

final readonly class TaxonomyDefinition
{
    /**
     * @param  list<string>  $languages  Resolved languages allowed for this taxonomy.
     * @param  'restrict'|'cascade'|'promote'  $deletionChildren
     * @param  'single'|'multiple'  $assignment
     * @param  list<class-string>  $models
     */
    public function __construct(
        public string $identifier,
        public array $languages,
        public bool $generatesSlug,
        public bool $uniqueName,
        public bool $uniqueSlug,
        public bool $hierarchical,
        public string $deletionChildren,
        public string $assignment,
        public array $models,
    ) {}

    public function allowsLanguage(string $language): bool
    {
        return in_array($language, $this->languages, true);
    }

    public function allowsModel(string $modelClass): bool
    {
        return $this->models === [] || in_array($modelClass, $this->models, true);
    }

    public function isSingleAssignment(): bool
    {
        return $this->assignment === 'single';
    }
}
