<?php

namespace Codemystify\TypesGenerator\Services;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class StructureParser
{
    private array $primitiveTypes;

    /** @var array<int, array{key: string, reason: string}> */
    private array $skippedKeys = [];

    /** @var array<int, array{key: string, type: string}> */
    private array $unknownTypes = [];

    private const TYPE_KEYWORDS = [
        'readonly', 'keyof', 'typeof', 'extends', 'infer', 'in', 'is', 'as', 'unique', 'new', 'true', 'false', 'this', 'asserts',
    ];

    private const BUILT_IN_TYPES = [
        'Partial', 'Readonly', 'Required', 'Pick', 'Omit', 'Exclude', 'Extract', 'NonNullable', 'ReturnType', 'Parameters',
        'InstanceType', 'Awaited', 'ReadonlyArray', 'ReadonlyMap', 'ReadonlySet', 'WeakMap', 'WeakSet', 'Iterable',
        'AsyncIterable', 'Uppercase', 'Lowercase', 'Capitalize', 'Uncapitalize',
        'object', 'null', 'undefined', 'never', 'unknown', 'void', 'bigint', 'symbol', 'Function',
        'Date', 'Record', 'Map', 'Set', 'File', 'Blob', 'FormData', 'URL', 'Promise', 'Array', 'Error', 'RegExp',
    ];

    public function __construct()
    {
        $this->primitiveTypes = config('types-generator.primitive_types', [
            'string', 'number', 'boolean', 'any', 'unknown', 'void',
        ]);
    }

    public function parse(array $structure, array $typeRegistry): array
    {
        return $this->parseStructure($structure, $typeRegistry, '');
    }

    private function parseStructure(array $structure, array $typeRegistry, string $prefix): array
    {
        if (empty($structure)) {
            return [];
        }

        $parsed = [];

        foreach ($structure as $key => $definition) {
            $name = is_string($key) ? trim($key) : '';
            $optional = str_ends_with($name, '?');

            if ($optional) {
                $name = rtrim(substr($name, 0, -1));
            }

            if ($name === '') {
                $this->skippedKeys[] = ['key' => $prefix.(string) $key, 'reason' => 'the key is not a non-empty string'];

                continue;
            }

            $path = $prefix.$name;

            try {
                $parsed[$name] = $this->parseTypeDefinition($definition, $typeRegistry, $path);

                if ($optional) {
                    $parsed[$name]['optional'] = true;
                }

                if (! isset($parsed[$name]['shape']) && ! $this->isKnownType($parsed[$name]['type'], $typeRegistry)) {
                    $this->unknownTypes[] = ['key' => $path, 'type' => $parsed[$name]['type']];
                }
            } catch (\InvalidArgumentException $e) {
                $this->skippedKeys[] = ['key' => $path, 'reason' => $e->getMessage()];
            } catch (\DomainException $e) {
                $this->unknownTypes[] = ['key' => $path, 'type' => $e->getMessage()];
            }
        }

        return $parsed;
    }

    /**
     * Returns the keys skipped since the last call and clears the list.
     *
     * @return array<int, array{key: string, reason: string}>
     */
    public function pullSkippedKeys(): array
    {
        $skipped = $this->skippedKeys;
        $this->skippedKeys = [];

        return $skipped;
    }

    /**
     * Returns the unknown type references found since the last call and clears the list.
     *
     * @return array<int, array{key: string, type: string}>
     */
    public function pullUnknownTypes(): array
    {
        $unknown = $this->unknownTypes;
        $this->unknownTypes = [];

        return $unknown;
    }

    /**
     * Type names a type string refers to, in first-seen order.
     *
     * Skips string literals, object keys and parameter names, member paths such as `Intl.Foo`,
     * and the names after `typeof` and `infer`.
     *
     * @return array<int, string>
     */
    public function referencedNames(string $type): array
    {
        $names = [];
        $length = strlen($type);
        $skipNextWord = false;
        $bound = $this->boundNames($type);
        $position = 0;

        while ($position < $length) {
            $char = $type[$position];

            if ($char === "'" || $char === '"' || $char === '`') {
                $position = $this->endOfStringLiteral($type, $position);

                continue;
            }

            if (ctype_digit($char) && preg_match('/\G\d[\w.]*/', $type, $number, 0, $position) === 1) {
                $position += strlen($number[0]);

                continue;
            }

            if (preg_match('/\G[A-Za-z_$][\w$]*/', $type, $match, 0, $position) !== 1) {
                $position++;

                continue;
            }

            $word = $match[0];
            $before = rtrim(substr($type, 0, $position));
            $after = substr($type, $position + strlen($word));
            $position += strlen($word);

            $isPassedOver = $skipNextWord
                || in_array($word, self::TYPE_KEYWORDS, true)
                || in_array($word, $bound, true)
                || str_ends_with($before, '.')
                || preg_match('/^\s*\./', $after) === 1
                || (preg_match('/^\s*\??\s*:/', $after) === 1 && ! str_ends_with($before, '?'));

            $skipNextWord = in_array($word, ['typeof', 'infer'], true);

            if (! $isPassedOver && ! in_array($word, $names, true)) {
                $names[] = $word;
            }
        }

        return $names;
    }

    /**
     * Names a type declares itself: the key of a mapped type and the name after `infer`.
     *
     * @return array<int, string>
     */
    private function boundNames(string $type): array
    {
        preg_match_all('/\[\s*([A-Za-z_$][\w$]*)\s+in\s/', $type, $mapped);
        preg_match_all('/\binfer\s+([A-Za-z_$][\w$]*)/', $type, $inferred);

        return array_merge($mapped[1], $inferred[1]);
    }

    /**
     * Splits a type on its top-level `|`, ignoring bars inside quotes, brackets and generics.
     *
     * @return array<int, string>
     */
    public function splitUnion(string $type): array
    {
        $parts = [];
        $depth = 0;
        $start = 0;
        $length = strlen($type);

        for ($position = 0; $position < $length; $position++) {
            $char = $type[$position];

            if ($char === "'" || $char === '"' || $char === '`') {
                $position = $this->endOfStringLiteral($type, $position) - 1;
            } elseif (str_contains('<([{', $char)) {
                $depth++;
            } elseif (str_contains(')]}', $char) || ($char === '>' && ($type[$position - 1] ?? '') !== '=')) {
                $depth--;
            } elseif ($char === '|' && $depth === 0) {
                $parts[] = trim(substr($type, $start, $position - $start));
                $start = $position + 1;
            }
        }

        $parts[] = trim(substr($type, $start));

        return array_values(array_filter($parts, fn (string $part): bool => $part !== ''));
    }

    private function endOfStringLiteral(string $type, int $start): int
    {
        $quote = $type[$start];
        $length = strlen($type);

        for ($position = $start + 1; $position < $length; $position++) {
            if ($type[$position] === '\\') {
                $position++;
            } elseif ($type[$position] === $quote) {
                return $position + 1;
            }
        }

        return $length;
    }

    public function isKnownType(string $type, array $typeRegistry): bool
    {
        foreach ($this->referencedNames($type) as $name) {
            $known = isset($typeRegistry[$name])
                || in_array($name, config('types-generator.primitive_types', $this->primitiveTypes), true)
                || in_array($name, config('types-generator.known_types', []), true)
                || in_array($name, self::BUILT_IN_TYPES, true)
                || ($name === config('types-generator.paginated.name', 'PaginatedResource') && config('types-generator.paginated.import') !== null);

            if (! $known) {
                return false;
            }
        }

        return true;
    }

    private function parseTypeDefinition(mixed $definition, array $typeRegistry, string $path): array
    {
        // Handle null or empty definitions
        if ($definition === null || $definition === '') {
            return [
                'type' => 'unknown',
                'isArray' => false,
                'optional' => true,
                'nullable' => true,
            ];
        }

        // Handle string definitions like 'string', 'CustomType', 'CustomType[]'
        if (is_string($definition)) {
            return $this->parseStringType($definition, $typeRegistry);
        }

        // Handle complex definitions like ['type' => 'string', 'optional' => true]
        if (is_array($definition) && isset($definition['type'])) {
            return $this->parseComplexType($definition, $typeRegistry, $path);
        }

        // Handle boolean, number, or other primitive values as fallback
        if (is_bool($definition)) {
            return [
                'type' => 'boolean',
                'isArray' => false,
                'optional' => false,
                'nullable' => false,
            ];
        }

        if (is_numeric($definition)) {
            return [
                'type' => 'number',
                'isArray' => false,
                'optional' => false,
                'nullable' => false,
            ];
        }

        if (is_array($definition)) {
            return $this->parseInlineShape($definition, $typeRegistry, $path);
        }

        throw new \InvalidArgumentException('Invalid type definition: '.json_encode($definition));
    }

    private function parseStringType(string $type, array $typeRegistry): array
    {
        $type = trim($type);

        if (empty($type)) {
            return [
                'type' => 'unknown',
                'isArray' => false,
                'optional' => true,
                'nullable' => true,
            ];
        }

        // Handle arrays like 'CustomType[]'
        if (str_ends_with($type, '[]')) {
            $baseType = trim(substr($type, 0, -2));

            if (empty($baseType)) {
                throw new \InvalidArgumentException('Invalid array type definition: '.$type);
            }

            $resolved = $this->resolveTypeReference($baseType, $typeRegistry);

            return [
                'type' => $resolved !== $baseType && count($this->splitUnion($resolved)) > 1 ? "({$resolved})" : $resolved,
                'isArray' => true,
                'optional' => false,
                'nullable' => false,
            ];
        }

        // Handle union types like 'string|null'
        if (str_contains($type, '|null')) {
            $baseType = trim(str_replace('|null', '', $type));

            if (empty($baseType)) {
                throw new \InvalidArgumentException('Invalid nullable type definition: '.$type);
            }

            return [
                'type' => $this->resolveTypeReference($baseType, $typeRegistry),
                'isArray' => false,
                'optional' => false,
                'nullable' => true,
            ];
        }

        // Handle complex union types like 'string|number'
        if (str_contains($type, '|') && ! str_contains($type, '|null')) {
            return [
                'type' => $type, // Keep original union type
                'isArray' => false,
                'optional' => false,
                'nullable' => false,
            ];
        }

        // Handle simple types
        return [
            'type' => $this->resolveTypeReference($type, $typeRegistry),
            'isArray' => false,
            'optional' => false,
            'nullable' => false,
        ];
    }

    private function parseComplexType(array $definition, array $typeRegistry, string $path): array
    {
        $base = is_array($definition['type'])
            ? $this->parseInlineShape($definition['type'], $typeRegistry, $path)
            : ['type' => $this->resolveTypeReference($definition['type'], $typeRegistry)];

        return [
            'type' => $base['type'],
            'isArray' => isset($definition['isArray']) ? $definition['isArray'] : false,
            'optional' => isset($definition['optional']) ? $definition['optional'] : false,
            'nullable' => isset($definition['nullable']) ? $definition['nullable'] : false,
        ] + (isset($base['shape']) ? ['shape' => $base['shape']] : []);
    }

    private function parseInlineShape(array $shape, array $typeRegistry, string $path): array
    {
        if ($shape === []) {
            throw new \InvalidArgumentException('an inline shape needs at least one key');
        }

        if (array_diff(array_keys($shape), ['isArray', 'optional', 'nullable']) === []) {
            throw new \InvalidArgumentException("a definition needs a 'type' key");
        }

        $children = $this->parseStructure($shape, $typeRegistry, $path.'.');

        $properties = array_map(
            fn (string $key, array $child): string => $key.($child['optional'] ? '?' : '').': '.$this->renderDefinition($child).';',
            array_keys($children),
            $children
        );

        return [
            'type' => '{ '.implode(' ', $properties).' }',
            'isArray' => false,
            'optional' => false,
            'nullable' => false,
            'shape' => $children,
        ];
    }

    private function renderDefinition(array $definition): string
    {
        $type = $definition['type'];

        if ($definition['isArray']) {
            $type = count($this->splitUnion($type)) > 1 ? "({$type})[]" : "{$type}[]";
        }

        return $definition['nullable'] ? "{$type} | null" : $type;
    }

    private function resolveTypeReference(string $type, array $typeRegistry): string
    {
        // Check if it's a custom type in registry
        if (isset($typeRegistry[$type])) {
            return $type; // Reference to custom type
        }

        // Check if it's a primitive type
        if (in_array($type, $this->primitiveTypes)) {
            return $type;
        }

        if (preg_match('/^Paginated<(.+)>$/s', $type, $paginated) === 1) {
            return $this->resolvePaginated($paginated[1], $typeRegistry);
        }

        return $this->resolveClassReference($type) ?? $type;
    }

    private function resolvePaginated(string $inner, array $typeRegistry): string
    {
        if (config('types-generator.paginated.import') === null) {
            throw new \DomainException("Paginated<{$inner}> (set types-generator.paginated.import to the module that exports ".config('types-generator.paginated.name', 'PaginatedResource').')');
        }

        return config('types-generator.paginated.name', 'PaginatedResource').'<'.$this->resolveTypeReference(trim($inner), $typeRegistry).'>';
    }

    /**
     * The type a class stands for: its #[GenerateTypes] name, or the union of a backed enum's values.
     * Returns null when the string is not such a class.
     *
     * @throws \DomainException for a pure enum
     */
    private function resolveClassReference(string $type): ?string
    {
        $class = ltrim($type, '\\');

        if (preg_match('/^[A-Za-z_]\w*(\\\\[A-Za-z_]\w*)*$/', $class) !== 1
            || in_array($class, self::BUILT_IN_TYPES, true)
            || in_array($class, config('types-generator.known_types', []), true)) {
            return null;
        }

        if (enum_exists($class)) {
            if (! is_subclass_of($class, \BackedEnum::class)) {
                throw new \DomainException("{$class} (a pure enum has no values: use a backed enum)");
            }

            $values = array_map(
                fn (\BackedEnum $case): string => is_int($case->value) ? (string) $case->value : "'".addcslashes($case->value, "'\\")."'",
                $class::cases()
            );

            return $values === [] ? 'never' : implode(' | ', $values);
        }

        return class_exists($class) ? $this->attributeName($class) : null;
    }

    private function attributeName(string $class): ?string
    {
        $reflection = new \ReflectionClass($class);
        $attributes = $reflection->getAttributes(GenerateTypes::class);

        if ($attributes === []) {
            foreach ($reflection->getMethods() as $method) {
                array_push($attributes, ...$method->getAttributes(GenerateTypes::class));
            }
        }

        $names = array_unique(array_map(fn (\ReflectionAttribute $attribute): string => $attribute->newInstance()->name, $attributes));

        return count($names) === 1 ? array_values($names)[0] : null;
    }
}
