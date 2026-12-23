<?php

use Codemystify\TypesGenerator\Services\SimpleTypeGeneratorService;
use Codemystify\TypesGenerator\Services\StructureParser;

function useFixtureSources(string $directory): void
{
    config([
        'types-generator.sources' => [__DIR__.'/../Fixtures/'.$directory],
        'types-generator.generation.generate_index' => false,
    ]);
}

describe('type registry', function () {
    it('fails with the class, key and type of an unknown type name', function () {
        useFixtureSources('Typo');

        $this->artisan('types:generate', ['--dry-run' => true])
            ->expectsOutputToContain("Codemystify\\TypesGenerator\\Tests\\Fixtures\\Typo\\TypoResource — key 'owner' in Typo uses unknown type 'Ownr'")
            ->assertExitCode(1);
    });

    it('fails a real run too, and writes nothing', function () {
        useFixtureSources('Typo');

        $results = app(SimpleTypeGeneratorService::class)->generateTypes(['dry_run' => false]);

        expect($results)->toBe([])
            ->and(app(SimpleTypeGeneratorService::class)->getUnknownTypes())->toHaveCount(1);
    });

    it('emits a type two files define identically once, and imports it elsewhere', function () {
        useFixtureSources('Collision');

        $results = app(SimpleTypeGeneratorService::class)->generateTypes(['dry_run' => true]);
        $contents = array_column($results, 'content', 'name');

        expect($contents['CollisionB'])->toContain("export type { Shared } from './collision-a';")
            ->and($contents['CollisionA'])->toContain('export interface Shared {')
            ->and($contents['CollisionB'])->not->toContain('export interface Shared')
            ->and($contents['CollisionB'])->toContain("import type { Shared } from './collision-a';")
            ->and(app(SimpleTypeGeneratorService::class)->getConflictWarnings())->toBe([]);
    });

    it('extends the smaller copy when one shape is a strict subset of the other', function () {
        useFixtureSources('Subset');

        $contents = array_column(app(SimpleTypeGeneratorService::class)->generateTypes(['dry_run' => true]), 'content', 'name');

        expect($contents['SubsetB'])->toContain("import type { Shared as SharedBase } from './subset-a';")
            ->and($contents['SubsetB'])->toContain("export interface Shared extends SharedBase {\n  extra: number;\n  more: boolean;\n}")
            ->and($contents['SubsetA'])->toContain("export interface Shared {\n  id: string;\n  name: string;\n}")
            ->and(app(SimpleTypeGeneratorService::class)->getConflictWarnings())->toBe([]);
    });

    it('keeps both copies and warns when two definitions conflict', function () {
        useFixtureSources('Conflict');

        $this->artisan('types:generate', ['--dry-run' => true])
            ->expectsOutputToContain("Type 'Shared' is defined differently in more than one place:")
            ->expectsOutputToContain('Defined in: Codemystify\TypesGenerator\Tests\Fixtures\Conflict\ConflictAResource, Codemystify\TypesGenerator\Tests\Fixtures\Conflict\ConflictBResource')
            ->expectsOutputToContain('A file that only uses it imports from: conflict-a')
            ->assertExitCode(0);

        $contents = array_column(app(SimpleTypeGeneratorService::class)->generateTypes(['dry_run' => true]), 'content', 'name');

        expect($contents['ConflictA'])->toContain("export interface Shared {\n  id: string;\n}")
            ->and($contents['ConflictB'])->toContain("export interface Shared {\n  id: number;\n}")
            ->and($contents['ConflictC'])->toContain("import type { Shared } from './conflict-a';");
    });

    it('warns when two definitions that write to one file differ', function () {
        useFixtureSources('SameFile');

        $this->artisan('types:generate', ['--dry-run' => true])
            ->expectsOutputToContain("Type 'Shared' is defined differently in more than one place:")
            ->expectsOutputToContain('Two of them write to same-file and differ: rename one.')
            ->assertExitCode(0);
    });

    it('imports registry types used inside unions and arrays without regex over the output', function () {
        useFixtureSources('Union');

        $contents = array_column(app(SimpleTypeGeneratorService::class)->generateTypes(['dry_run' => true]), 'content', 'name');

        expect($contents['UnionB'])->toContain("import type { Badge } from './union-a';")
            ->and($contents['UnionB'])->toContain('mixed: string|Badge;')
            ->and($contents['UnionB'])->toContain('list: Badge[] | null;')
            ->and($contents['UnionB'])->toContain('generic: Record<string, Badge>;')
            ->and($contents['UnionB'])->toContain('grouped: (Badge|string)[];')
            ->and(substr_count($contents['UnionB'], 'import type'))->toBe(1);
    });

    it('fails on an unknown name inside a union', function () {
        useFixtureSources('UnionTypo');

        $this->artisan('types:generate', ['--dry-run' => true])
            ->expectsOutputToContain("key 'mixed' in UnionTypo uses unknown type 'Ownr|string'")
            ->expectsOutputToContain("key 'maybe' in UnionTypo uses unknown type 'Ownr'")
            ->expectsOutputToContain("key 'generic' in UnionTypo uses unknown type 'Array<Ownr>'")
            ->assertExitCode(1);
    });

    it('discovers a class whose docblock mentions the class keyword', function () {
        useFixtureSources('Docblock');

        $results = app(SimpleTypeGeneratorService::class)->generateTypes(['dry_run' => true]);

        expect(array_column($results, 'name'))->toBe(['Docblock']);
    });

    it('strips only a leading app/ from a source path', function () {
        $resolvePath = new ReflectionMethod(SimpleTypeGeneratorService::class, 'resolvePath');

        expect($resolvePath->invoke(app(SimpleTypeGeneratorService::class), 'app/Domain/webapp/X'))
            ->toBe(app_path('Domain/webapp/X'));
    });
});

describe('known type rule', function () {
    $parse = fn (string $type): array => app(StructureParser::class)->parse(['field' => $type], []);

    it('accepts valid TypeScript forms it does not resolve', function (string $type) use ($parse) {
        $parse($type);

        expect(app(StructureParser::class)->pullUnknownTypes())->toBe([]);
    })->with([
        'Map<string, number>', 'Set<string>', 'Omit<Date, "a">', 'Pick<Date, "a">', 'Required<Date>', 'NonNullable<string>',
        'Exclude<string, "a">', 'Extract<string, "a">', 'ReturnType<typeof f>', '[string, number]', 'readonly string[]',
        'bigint', 'symbol', 'Function', 'File', 'Blob', 'Record', 'Date', "'draft'", '42', 'Promise<string>', 'string[][]',
    ]);

    it('lists the type names inside generics, groups, arrays and function types', function (string $type, array $expected) {
        expect(app(StructureParser::class)->referencedNames($type))->toBe($expected);
    })->with([
        ['Array<A|B>', ['Array', 'A', 'B']],
        ['(A|B)[]', ['A', 'B']],
        ['Record<string, Foo>', ['Record', 'string', 'Foo']],
        ['Map<Foo, Bar[]>', ['Map', 'Foo', 'Bar']],
        ['Promise<Foo | null>', ['Promise', 'Foo', 'null']],
        ['{ a: B }', ['B']],
        ['(a: A) => B | C', ['A', 'B', 'C']],
        ["'it\\'s' | Foo", ['Foo']],
        ['"a|b" | Foo', ['Foo']],
        ['ReturnType<typeof run>', ['ReturnType']],
        ['readonly Foo[]', ['Foo']],
        ['Intl.DateTimeFormat', []],
    ]);

    it('rejects an unknown name inside a generic', function () use ($parse) {
        $parse('Array<Ownr>');

        expect(app(StructureParser::class)->pullUnknownTypes())->toBe([['key' => 'field', 'type' => 'Array<Ownr>']]);
    });

    it('rejects a bare unknown identifier', function () use ($parse) {
        $parse('Ownr');

        expect(app(StructureParser::class)->pullUnknownTypes())->toBe([['key' => 'field', 'type' => 'Ownr']]);
    });

    it('accepts a name listed in known_types', function () use ($parse) {
        config(['types-generator.known_types' => ['GlobalThing']]);

        $parse('GlobalThing[]');

        expect(app(StructureParser::class)->pullUnknownTypes())->toBe([]);
    });
});
