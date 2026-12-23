<?php

namespace Codemystify\TypesGenerator\Services;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class TypeRegistry
{
    /** @var array<int, array{name: string, class: string, structure: array, source: string}> */
    private array $relatedTypes = [];

    /** @var array<string, array> */
    private array $mainStructures = [];

    /** @var array<int, string> */
    private array $collisionWarnings = [];

    /** @var array<string, array>|null */
    private ?array $names = null;

    public function register(string $class, GenerateTypes $attribute, string $source): void
    {
        $this->names = null;

        if (! empty($attribute->structure)) {
            $this->mainStructures[$attribute->name] ??= $attribute->structure;
        }

        foreach ($attribute->types as $typeName => $structure) {
            $this->relatedTypes[] = ['name' => $typeName, 'class' => $class, 'structure' => $structure, 'source' => $source];
        }
    }

    /**
     * Every name a structure may reference, mapped to its structure.
     *
     * @return array<string, array>
     */
    public function names(): array
    {
        return $this->names ??= $this->resolve();
    }

    /**
     * @return array<int, string>
     */
    public function collisionWarnings(): array
    {
        $this->names();

        return $this->collisionWarnings;
    }

    /**
     * @return array<string, array>
     */
    private function resolve(): array
    {
        $entries = $this->relatedTypes;
        usort($entries, fn (array $a, array $b): int => [$a['name'], $a['class']] <=> [$b['name'], $b['class']]);

        $winners = [];
        $conflicts = [];

        foreach ($entries as $entry) {
            if (! isset($winners[$entry['name']])) {
                $winners[$entry['name']] = $entry;

                continue;
            }

            $conflicts[$entry['name']][] = $entry['source'];
        }

        $this->collisionWarnings = [];
        foreach ($conflicts as $typeName => $sources) {
            $this->collisionWarnings[] = "Type collision detected for '{$typeName}':\n"
                ."   - Original definition in: {$winners[$typeName]['source']}\n"
                .'   - Conflicting definitions in: '.implode(', ', $sources)."\n"
                .'   Consider renaming the type in one of the files to avoid conflicts.';
        }

        $names = $this->mainStructures;
        foreach ($winners as $typeName => $entry) {
            $names[$typeName] = $entry['structure'];
        }

        return $names;
    }
}
