<?php

namespace Codemystify\TypesGenerator\Services;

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
        if (empty($structure)) {
            return [];
        }

        $parsed = [];

        foreach ($structure as $key => $definition) {
            if (! is_string($key) || trim($key) === '') {
                $this->skippedKeys[] = ['key' => (string) $key, 'reason' => 'the key is not a non-empty string'];

                continue;
            }

            try {
                $parsed[$key] = $this->parseTypeDefinition($definition, $typeRegistry);

                if (! $this->isKnownType($parsed[$key]['type'], $typeRegistry)) {
                    $this->unknownTypes[] = ['key' => $key, 'type' => $parsed[$key]['type']];
                }
            } catch (\InvalidArgumentException $e) {
                $this->skippedKeys[] = ['key' => $key, 'reason' => $e->getMessage()];

                continue;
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
                || str_ends_with($before, '.')
                || preg_match('/^\s*\./', $after) === 1
                || preg_match('/^\s*\??\s*:/', $after) === 1;

            $skipNextWord = in_array($word, ['typeof', 'infer'], true);

            if (! $isPassedOver && ! in_array($word, $names, true)) {
                $names[] = $word;
            }
        }

        return $names;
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
                || in_array($name, self::BUILT_IN_TYPES, true);

            if (! $known) {
                return false;
            }
        }

        return true;
    }

    private function parseTypeDefinition(mixed $definition, array $typeRegistry): array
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
            return $this->parseComplexType($definition, $typeRegistry);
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
            throw new \InvalidArgumentException('give nested shapes a named type in types:');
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

            return [
                'type' => $this->resolveTypeReference($baseType, $typeRegistry),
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

    private function parseComplexType(array $definition, array $typeRegistry): array
    {
        return [
            'type' => $this->resolveTypeReference($definition['type'], $typeRegistry),
            'isArray' => isset($definition['isArray']) ? $definition['isArray'] : false,
            'optional' => isset($definition['optional']) ? $definition['optional'] : false,
            'nullable' => isset($definition['nullable']) ? $definition['nullable'] : false,
        ];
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

        // If not found in registry and not primitive, assume it's a custom type
        return $type;
    }
}
