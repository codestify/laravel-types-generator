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
    private array $conflictWarnings = [];

    /** @var array<string, array{owner: string, actions: array<string, array{action: string, baseKeys: array<int, string>}>}> */
    private array $plans = [];

    /** @var array<string, array>|null */
    private ?array $names = null;

    public function __construct(private StructureParser $parser) {}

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
     * Warnings for types two files define differently.
     *
     * @return array<int, string>
     */
    public function conflictWarnings(): array
    {
        $this->names();

        return $this->conflictWarnings;
    }

    /**
     * File that owns a type defined in more than one file, or null when it has one definition.
     */
    public function ownerOf(string $typeName): ?string
    {
        $this->names();

        return $this->plans[$typeName]['owner'] ?? null;
    }

    /**
     * What the file `$source` does with `$typeName`: emit it, import it from the owner, or extend the owner's copy.
     *
     * @return array{action: string, baseKeys: array<int, string>}
     */
    public function actionFor(string $typeName, string $source): array
    {
        $this->names();

        return $this->plans[$typeName]['actions'][$source] ?? ['action' => 'emit', 'baseKeys' => []];
    }

    /**
     * @return array<string, array>
     */
    private function resolve(): array
    {
        $entries = $this->relatedTypes;
        usort($entries, fn (array $a, array $b): int => [$a['name'], $a['class']] <=> [$b['name'], $b['class']]);

        $byName = [];
        foreach ($entries as $entry) {
            $byName[$entry['name']][] = $entry;
        }

        $names = $this->mainStructures;
        foreach ($byName as $typeName => $definitions) {
            $names[$typeName] = $definitions[0]['structure'];
        }

        $this->plans = [];
        $this->conflictWarnings = [];
        foreach ($byName as $typeName => $definitions) {
            if (count($definitions) > 1) {
                $this->plans[$typeName] = $this->plan($typeName, $definitions, $names);
            }
        }

        return $names;
    }

    /**
     * @param  array<int, array{name: string, class: string, structure: array, source: string}>  $definitions
     *
     * @return array{owner: string, actions: array<string, array{action: string, baseKeys: array<int, string>}>}
     */
    private function plan(string $typeName, array $definitions, array $names): array
    {
        $shapes = array_map(fn (array $definition): array => $this->shapeOf($definition['structure'], $names), $definitions);
        $classes = implode(', ', array_column($definitions, 'class'));
        $ownerSource = $definitions[0]['source'];

        $sameFileConflict = $this->sourceWithDifferingShapes($definitions, $shapes);
        if ($sameFileConflict !== null) {
            $this->conflictWarnings[] = "Type '{$typeName}' is defined differently in more than one place:\n"
                ."   - Defined in: {$classes}\n"
                ."   - Two of them write to {$sameFileConflict} and differ: rename one.";

            return ['owner' => $ownerSource, 'actions' => []];
        }

        $firstPerSource = [];
        foreach ($definitions as $index => $definition) {
            $firstPerSource[$definition['source']] ??= $index;
        }
        $definitions = array_values(array_intersect_key($definitions, array_flip($firstPerSource)));
        $shapes = array_values(array_intersect_key($shapes, array_flip($firstPerSource)));

        $baseIndex = $this->baseIndex($shapes);

        if ($baseIndex === null) {
            $this->conflictWarnings[] = "Type '{$typeName}' is defined differently in more than one place:\n"
                ."   - Defined in: {$classes}\n"
                ."   - Each file keeps its own copy. A file that only uses it imports from: {$ownerSource}";

            return ['owner' => $ownerSource, 'actions' => []];
        }

        $shapeJson = array_map('json_encode', $shapes);
        $ownerIndex = array_search($shapeJson[$baseIndex], $shapeJson, true);
        $baseKeys = array_keys($shapes[$baseIndex]);

        $actions = [];
        foreach ($definitions as $index => $definition) {
            $actions[$definition['source']] = match (true) {
                $index === $ownerIndex => ['action' => 'emit', 'baseKeys' => []],
                $shapeJson[$index] === $shapeJson[$baseIndex] => ['action' => 'import', 'baseKeys' => []],
                default => ['action' => 'extend', 'baseKeys' => $baseKeys],
            };
        }

        return ['owner' => $definitions[$ownerIndex]['source'], 'actions' => $actions];
    }

    /**
     * @param  array<int, array{source: string}>  $definitions
     * @param  array<int, array<string, array>>  $shapes
     */
    private function sourceWithDifferingShapes(array $definitions, array $shapes): ?string
    {
        $seen = [];

        foreach ($definitions as $index => $definition) {
            $json = json_encode($shapes[$index]);

            if (isset($seen[$definition['source']]) && $seen[$definition['source']] !== $json) {
                return $definition['source'];
            }

            $seen[$definition['source']] ??= $json;
        }

        return null;
    }

    /**
     * The index of the smallest shape that every other shape contains, or null when there is none.
     *
     * @param  array<int, array<string, array>>  $shapes
     */
    private function baseIndex(array $shapes): ?int
    {
        $bySize = array_keys($shapes);
        usort($bySize, fn (int $a, int $b): int => count($shapes[$a]) <=> count($shapes[$b]));

        $candidate = $bySize[0];
        foreach ($shapes as $shape) {
            foreach ($shapes[$candidate] as $key => $definition) {
                if (! isset($shape[$key]) || $shape[$key] !== $definition) {
                    return null;
                }
            }
        }

        return $candidate;
    }

    /**
     * @return array<string, array>
     */
    private function shapeOf(array $structure, array $names): array
    {
        $shape = $this->parser->parse($structure, $names);
        $this->parser->pullSkippedKeys();
        $this->parser->pullUnknownTypes();
        ksort($shape);

        return $shape;
    }
}
