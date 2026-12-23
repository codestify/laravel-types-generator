<?php

namespace Codemystify\TypesGenerator\Testing;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;
use Codemystify\TypesGenerator\Services\SimpleTypeGeneratorService;
use Codemystify\TypesGenerator\Services\StructureParser;
use PHPUnit\Framework\Assert;
use ReflectionClass;

class TypeMatcher
{
    public static function register(): void
    {
        expect()->extend('toMatchType', function (string $type): mixed {
            $problems = app(TypeMatcher::class)->problems($this->value, $type);

            Assert::assertSame([], $problems, "The array does not match type '{$type}':\n - ".implode("\n - ", $problems));

            return $this;
        });
    }

    public function __construct(
        private SimpleTypeGeneratorService $service,
        private StructureParser $parser,
    ) {}

    /** @var array<string, array<string, array>> */
    private static array $registries = [];

    public static function flush(): void
    {
        self::$registries = [];
    }

    /**
     * Problems found when comparing `$actual` with a class's `#[GenerateTypes]` structure or a named type.
     *
     * @return array<int, string>
     */
    public function problems(mixed $actual, string $type): array
    {
        $names = $this->names();
        $structure = $names[$type] ?? null;

        if (class_exists($type)) {
            [$structure, $local] = $this->structureOf($type);
            $names = array_merge($names, $local);
        }

        if ($structure === null) {
            return ["no #[GenerateTypes] structure found for '{$type}'"];
        }

        return $this->compareStructure(json_decode(json_encode($actual), true), $structure, $names, '');
    }

    /**
     * @return array<string, array>
     */
    private function names(): array
    {
        $key = md5(json_encode(config('types-generator.sources', [])));

        return self::$registries[$key] ??= $this->service->typeRegistry()->names();
    }

    /**
     * @return array{0: ?array, 1: array<string, array>}
     */
    private function structureOf(string $class): array
    {
        $reflection = new ReflectionClass($class);
        $attributes = $reflection->getAttributes(GenerateTypes::class);

        foreach ($reflection->getMethods() as $method) {
            $attributes = array_merge($attributes, $method->getAttributes(GenerateTypes::class));
        }

        $structure = null;
        $local = [];

        foreach ($attributes as $attribute) {
            $instance = $attribute->newInstance();

            if ($structure === null && ! empty($instance->structure)) {
                $structure = $instance->structure;
            }

            $local = array_merge($local, $instance->types);
        }

        return [$structure, $local];
    }

    /**
     * @return array<int, string>
     */
    private function compareStructure(mixed $actual, array $structure, array $names, string $path): array
    {
        $definitions = $this->parser->parse($structure, $names);
        $this->parser->pullSkippedKeys();
        $this->parser->pullUnknownTypes();

        return $this->compareDefinitions($actual, $definitions, $names, $path);
    }

    /**
     * @param  array<string, array>  $definitions
     *
     * @return array<int, string>
     */
    private function compareDefinitions(mixed $actual, array $definitions, array $names, string $path): array
    {
        $where = $path === '' ? '' : "{$path}: ";

        if (! is_array($actual) || ($actual !== [] && array_is_list($actual))) {
            return [$where.'expected an object, got '.get_debug_type($actual)];
        }

        $problems = [];

        foreach ($definitions as $key => $definition) {
            $keyPath = $path === '' ? $key : "{$path}.{$key}";

            if (! array_key_exists($key, $actual)) {
                if (! $definition['optional']) {
                    $problems[] = "{$keyPath}: missing key";
                }

                continue;
            }

            array_push($problems, ...$this->compareValue($actual[$key], $definition, $names, $keyPath));
        }

        foreach (array_diff(array_keys($actual), array_keys($definitions)) as $extra) {
            $problems[] = ($path === '' ? $extra : "{$path}.{$extra}").': extra key not declared in the type';
        }

        return $problems;
    }

    /**
     * @return array<int, string>
     */
    private function compareValue(mixed $value, array $definition, array $names, string $path): array
    {
        if ($value === null && $definition['nullable']) {
            return [];
        }

        if (isset($definition['shape'])) {
            return $this->compareShape($value, $definition, $names, $path);
        }

        if (! $definition['isArray']) {
            return $this->compareType($value, $definition['type'], $names, $path);
        }

        if (! is_array($value) || ! array_is_list($value)) {
            return ["{$path}: expected {$this->describe($definition)}, got ".get_debug_type($value)];
        }

        return $this->compareItems($value, $definition['type'], $names, $path);
    }

    /**
     * @return array<int, string>
     */
    private function compareShape(mixed $value, array $definition, array $names, string $path): array
    {
        if (! $definition['isArray']) {
            return $this->compareDefinitions($value, $definition['shape'], $names, $path);
        }

        if (! is_array($value) || ! array_is_list($value)) {
            return ["{$path}: expected object[], got ".get_debug_type($value)];
        }

        $problems = [];

        foreach ($value as $index => $item) {
            array_push($problems, ...$this->compareDefinitions($item, $definition['shape'], $names, "{$path}[{$index}]"));
        }

        return $problems;
    }

    /**
     * @return array<int, string>
     */
    private function compareItems(array $items, string $type, array $names, string $path): array
    {
        $problems = [];

        foreach ($items as $index => $item) {
            array_push($problems, ...$this->compareType($item, $type, $names, "{$path}[{$index}]"));
        }

        return $problems;
    }

    /**
     * @return array<int, string>
     */
    private function compareType(mixed $value, string $type, array $names, string $path): array
    {
        $alternatives = $this->parser->splitUnion($type);
        $firstProblems = null;

        foreach ($alternatives as $alternative) {
            $found = $this->compareAlternative($value, $alternative, $names, $path);

            if ($found === []) {
                return [];
            }

            $firstProblems ??= $found;
        }

        return count($alternatives) === 1 && $firstProblems !== null
            ? $firstProblems
            : ["{$path}: expected {$type}, got ".get_debug_type($value)];
    }

    /**
     * @return array<int, string>
     */
    private function compareAlternative(mixed $value, string $type, array $names, string $path): array
    {
        $unwrapped = $this->unwrapParentheses($type);

        if ($unwrapped !== $type) {
            return $this->compareType($value, $unwrapped, $names, $path);
        }

        if (str_ends_with($type, '[]')) {
            return $this->compareList($value, substr($type, 0, -2), $names, $path);
        }

        if (isset($names[$type])) {
            return $this->compareStructure($value, $names[$type], $names, $path);
        }

        if (preg_match('/^(\w+)<(.*)>$/s', $type, $generic) === 1) {
            return $this->compareGeneric($value, $generic[1], $generic[2], $names, $path);
        }

        if ($this->matchesScalar($value, $type)) {
            return [];
        }

        if ($this->isScalarType($type)) {
            return ["{$path}: expected {$type}, got ".get_debug_type($value)];
        }

        return $this->parser->isKnownType($type, $names) ? [] : ["{$path}: unknown type '{$type}'"];
    }

    /**
     * @return array<int, string>
     */
    private function compareList(mixed $value, string $itemType, array $names, string $path): array
    {
        if (! is_array($value) || ! array_is_list($value)) {
            return ["{$path}: expected {$itemType}[], got ".get_debug_type($value)];
        }

        return $this->compareItems($value, $itemType, $names, $path);
    }

    /**
     * @return array<int, string>
     */
    private function compareGeneric(mixed $value, string $outer, string $inner, array $names, string $path): array
    {
        if (! $this->parser->isKnownType($outer, $names)) {
            return ["{$path}: unknown type '{$outer}'"];
        }

        if ($outer === config('types-generator.paginated.name', 'PaginatedResource')) {
            return $this->comparePaginated($value, $inner, $names, $path);
        }

        return match ($outer) {
            'Array', 'ReadonlyArray' => $this->compareList($value, $inner, $names, $path),
            'Record' => is_array($value) ? [] : ["{$path}: expected {$outer}, got ".get_debug_type($value)],
            default => [],
        };
    }

    /**
     * @return array<int, string>
     */
    private function comparePaginated(mixed $value, string $inner, array $names, string $path): array
    {
        $structure = [
            'data' => "{$inner}[]",
            'links' => ['first' => 'string|null', 'last' => 'string|null', 'prev' => 'string|null', 'next' => 'string|null'],
            'meta' => [
                'current_page' => 'number',
                'from' => 'number|null',
                'last_page' => 'number',
                'links' => ['type' => ['url' => 'string|null', 'label' => 'string', 'active' => 'boolean'], 'isArray' => true],
                'path' => 'string',
                'per_page' => 'number',
                'to' => 'number|null',
                'total' => 'number',
            ],
        ];

        return $this->compareStructure($value, $structure, $names, $path);
    }

    private function unwrapParentheses(string $type): string
    {
        $type = trim($type);

        while (str_starts_with($type, '(') && str_ends_with($type, ')') && $this->isWrapped($type)) {
            $type = trim(substr($type, 1, -1));
        }

        return $type;
    }

    private function isWrapped(string $type): bool
    {
        $depth = 0;
        $last = strlen($type) - 1;

        foreach (str_split($type) as $index => $char) {
            $depth += $char === '(' ? 1 : ($char === ')' ? -1 : 0);

            if ($depth === 0 && $index < $last) {
                return false;
            }
        }

        return true;
    }

    private function isScalarType(string $type): bool
    {
        return in_array($type, ['string', 'number', 'boolean', 'null', 'true', 'false'], true)
            || preg_match('/^([\'"])(.*)\1$/', $type) === 1
            || is_numeric($type);
    }

    private function matchesScalar(mixed $value, string $type): bool
    {
        return match (true) {
            in_array($type, ['any', 'unknown'], true) => true,
            $type === 'string' => is_string($value),
            $type === 'number' => is_int($value) || is_float($value),
            $type === 'boolean' => is_bool($value),
            $type === 'null' => $value === null,
            $type === 'true' => $value === true,
            $type === 'false' => $value === false,
            preg_match('/^([\'"])(.*)\1$/', $type, $literal) === 1 => $value === preg_replace('/\\\\([\'\\\\])/', '$1', $literal[2]),
            is_numeric($type) => (is_int($value) || is_float($value)) && $value == $type,
            default => false,
        };
    }

    private function describe(array $definition): string
    {
        return $definition['type'].($definition['isArray'] ? '[]' : '').($definition['nullable'] ? '|null' : '');
    }
}
