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

    it('still shows the collision warning through the command', function () {
        useFixtureSources('Collision');

        $this->artisan('types:generate', ['--dry-run' => true])
            ->expectsOutputToContain("Type collision detected for 'Shared':")
            ->expectsOutputToContain('Original definition in: collision-a')
            ->expectsOutputToContain('Conflicting definitions in: collision-b')
            ->expectsOutputToContain('Consider renaming the type in one of the files to avoid conflicts.')
            ->assertExitCode(0);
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
        'Map<string, number>', 'Set<string>', 'Omit<Foo, "a">', 'Pick<Foo, "a">', 'Required<Foo>', 'NonNullable<string>',
        'Exclude<string, "a">', 'Extract<string, "a">', 'ReturnType<typeof f>', '[string, number]', 'readonly string[]',
        'bigint', 'symbol', 'Function', 'File', 'Blob', 'Record', 'Date', "'draft'", '42', 'Promise<string>', 'string[][]',
    ]);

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
