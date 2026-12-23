<?php

use Codemystify\TypesGenerator\Services\SimpleTypeGeneratorService;
use Codemystify\TypesGenerator\Services\StructureParser;
use Codemystify\TypesGenerator\Testing\TypeMatcher;
use Codemystify\TypesGenerator\Tests\Fixtures\Grammar\GrammarEventResource;
use Codemystify\TypesGenerator\Tests\Fixtures\Local\LocalBResource;
use Codemystify\TypesGenerator\Tests\Fixtures\Pag\PagListResource;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\ExpectationFailedException;

function grammarContent(string $directory): string
{
    config([
        'types-generator.sources' => [__DIR__.'/../Fixtures/'.$directory],
        'types-generator.generation.generate_index' => false,
    ]);

    return array_column(app(SimpleTypeGeneratorService::class)->generateTypes(['dry_run' => true]), 'content', 'name')['GrammarEvent'];
}

describe('optional key shorthand', function () {
    it('strips the question mark from the key and marks it optional', function () {
        $result = (new StructureParser)->parse(['tags?' => 'string[]', 'id' => 'string'], []);

        expect(array_keys($result))->toBe(['tags', 'id'])
            ->and($result['tags']['optional'])->toBeTrue()
            ->and($result['id']['optional'])->toBeFalse();
    });

    it('skips a key that is only a question mark', function () {
        $parser = new StructureParser;

        expect($parser->parse(['?' => 'string'], []))->toBe([])
            ->and($parser->pullSkippedKeys())->toHaveCount(1);
    });

    it('emits an optional property', function () {
        expect(grammarContent('Grammar'))->toContain('  tags?: GrammarTag[];');
    });
});

describe('class references', function () {
    it('resolves a class to its attribute name and imports it', function () {
        $content = grammarContent('Grammar');

        expect($content)->toContain('  owner: GrammarTag | null;')
            ->and($content)->toContain("import type { GrammarTag } from './grammar-tag';");
    });

    it('fails with the unknown type for a missing class and a class without the attribute', function () {
        config(['types-generator.sources' => [__DIR__.'/../Fixtures/GrammarBad'], 'types-generator.generation.generate_index' => false]);
        $service = app(SimpleTypeGeneratorService::class);

        expect($service->generateTypes(['dry_run' => false]))->toBe([])
            ->and(array_column($service->getUnknownTypes(), 'key'))->toContain('missing', 'bare');

        $this->artisan('types:generate', ['--dry-run' => true])->assertExitCode(1);
    });
});

describe('backed enums', function () {
    it('emits a union of the values, strings quoted and ints bare', function () {
        $content = grammarContent('Grammar');

        expect($content)->toContain("  status: 'draft' | 'published';")
            ->and($content)->toContain('  levels: (1 | 2)[];');
    });

    it('fails clearly for a pure enum', function () {
        config(['types-generator.sources' => [__DIR__.'/../Fixtures/GrammarBad']]);
        $service = app(SimpleTypeGeneratorService::class);

        $service->generateTypes(['dry_run' => true]);
        $plain = array_values(array_filter($service->getUnknownTypes(), fn (array $found): bool => $found['key'] === 'plain'));

        expect($plain)->toHaveCount(1)
            ->and($plain[0]['type'])->toContain('GrammarPlain (a pure enum has no values: use a backed enum)');
    });
});

describe('inline shapes', function () {
    it('emits an inline object type, nested and in an array', function () {
        $content = grammarContent('Grammar');

        expect($content)->toContain('  address: { line1: string; city: string | null; geo?: { lat: number; }; };')
            ->and($content)->toContain('  places: { name: string; }[];');
    });

    it('still reads an array with a type key as a definition', function () {
        $result = (new StructureParser)->parse(['a' => ['type' => 'string', 'optional' => true, 'properties' => ['x' => 'string']]], []);

        expect($result['a'])->toBe(['type' => 'string', 'isArray' => false, 'optional' => true, 'nullable' => false]);
    });

    it('reports an unknown type inside a shape with its path', function () {
        $parser = new StructureParser;
        $parser->parse(['address' => ['city' => 'Cty']], []);

        expect($parser->pullUnknownTypes())->toBe([['key' => 'address.city', 'type' => 'Cty']]);
    });
});

describe('conditional and mapped types', function () {
    it('finds the types in the branches of a conditional type', function () {
        expect((new StructureParser)->referencedNames('A extends B ? Foo : Bar'))->toBe(['A', 'B', 'Foo', 'Bar']);
    });

    it('still treats a word before a colon in an object as a key', function () {
        expect((new StructureParser)->referencedNames('{ a: Foo; b?: Bar }'))->toBe(['Foo', 'Bar']);
    });

    it('does not report the key of a mapped type', function () {
        expect((new StructureParser)->referencedNames('{ [K in Keys]: K }'))->toBe(['Keys']);
    });

    it('does not report an inferred name used again', function () {
        expect((new StructureParser)->referencedNames('T extends Array<infer U> ? U : never'))->toBe(['T', 'Array', 'never']);
    });
});

describe('splitUnion', function () {
    it('keeps a bar inside generics together', function () {
        expect((new StructureParser)->splitUnion('Array<A | B> | C'))->toBe(['Array<A | B>', 'C']);
    });

    it('does not read the arrow of a function type as a closing bracket', function () {
        expect((new StructureParser)->splitUnion('((x: A) => B | C) | D'))->toBe(['((x: A) => B | C)', 'D'])
            ->and((new StructureParser)->splitUnion('(x: A) => B | C'))->toBe(['(x: A) => B', 'C']);
    });
});

describe('matcher grammar', function () {
    beforeEach(function () {
        TypeMatcher::register();
        TypeMatcher::flush();
        config(['types-generator.sources' => [__DIR__.'/../Fixtures/Grammar']]);
        $this->valid = [
            'id' => 'a',
            'owner' => null,
            'status' => 'draft',
            'levels' => [1, 2],
            'address' => ['line1' => 'x', 'city' => null],
            'places' => [['name' => 'p']],
        ];
    });

    it('accepts an absent optional key, a resolved class, an enum value and inline shapes', function () {
        expect($this->valid)->toMatchType(GrammarEventResource::class)
            ->and(array_merge($this->valid, ['tags' => [['label' => 'a']], 'owner' => ['label' => 'b']]))->toMatchType('GrammarEvent');
    });

    it('rejects a wrong item of a resolved class', function () {
        expect(fn () => expect(array_merge($this->valid, ['tags' => [['nope' => 1]]]))->toMatchType(GrammarEventResource::class))
            ->toThrow(ExpectationFailedException::class, 'tags[0].label: missing key');
    });

    it('rejects a value that is not an enum case', function () {
        expect(fn () => expect(array_merge($this->valid, ['status' => 'gone']))->toMatchType(GrammarEventResource::class))
            ->toThrow(ExpectationFailedException::class, 'status: expected');
        expect(fn () => expect(array_merge($this->valid, ['levels' => [1, 3]]))->toMatchType(GrammarEventResource::class))
            ->toThrow(ExpectationFailedException::class, 'levels[1]: expected');
    });

    it('checks an inline shape recursively, also in an array', function () {
        expect(fn () => expect(array_merge($this->valid, ['address' => ['line1' => 1, 'city' => null, 'geo' => ['lat' => 'x']]]))->toMatchType(GrammarEventResource::class))
            ->toThrow(ExpectationFailedException::class, 'address.geo.lat: expected number, got string');
        expect(fn () => expect(array_merge($this->valid, ['places' => [['name' => 'p'], ['nope' => 1]]]))->toMatchType(GrammarEventResource::class))
            ->toThrow(ExpectationFailedException::class, 'places[1].name: missing key');
    });
});

describe('matcher registry', function () {
    beforeEach(function () {
        TypeMatcher::register();
        TypeMatcher::flush();
    });

    it('prefers a type defined in the class over a registry type of the same name', function () {
        config(['types-generator.sources' => [__DIR__.'/../Fixtures/Local']]);

        expect(['s' => ['b' => 1]])->toMatchType(LocalBResource::class);
        expect(fn () => expect(['s' => ['a' => 'x']])->toMatchType(LocalBResource::class))
            ->toThrow(ExpectationFailedException::class, 's.b: missing key');
    });

    it('rebuilds the registry after flush', function () {
        config(['types-generator.sources' => [__DIR__.'/../Fixtures/Local']]);
        expect(['a' => 'x'])->not->toMatchType('LocalA');
        TypeMatcher::flush();
        config(['types-generator.sources' => [__DIR__.'/../Fixtures/Match']]);

        expect(app(TypeMatcher::class)->problems([], 'MatchHost'))->toBe(['name: missing key']);
    });
});

describe('Paginated', function () {
    beforeEach(function () {
        config(['types-generator.sources' => [__DIR__.'/../Fixtures/Pag'], 'types-generator.generation.generate_index' => false]);
    });

    it('fails with the unknown type and the config key when no import is set', function () {
        $service = app(SimpleTypeGeneratorService::class);

        expect($service->generateTypes(['dry_run' => true]))->toBe([])
            ->and($service->getUnknownTypes()[0]['type'])->toContain('types-generator.paginated.import');
        $this->artisan('types:generate', ['--dry-run' => true])->assertExitCode(1);
    });

    it('emits the configured name and one import, with the item type imported too', function () {
        config(['types-generator.paginated.import' => '@/types']);
        $content = array_column(app(SimpleTypeGeneratorService::class)->generateTypes(['dry_run' => true]), 'content', 'name')['PagList'];

        expect($content)->toContain('  tags: PaginatedResource<PagTag>;')
            ->and($content)->toContain('  more: PaginatedResource<PagTag> | null;')
            ->and($content)->toContain("import type { PagTag } from './pag-tag';")
            ->and(substr_count($content, "import type { PaginatedResource } from '@/types';"))->toBe(1);
    });

    it('matches the Laravel resource page shape and reports what differs', function () {
        TypeMatcher::register();
        TypeMatcher::flush();
        config(['types-generator.paginated.import' => '@/types']);
        $page = [
            'data' => [['label' => 'a']],
            'links' => ['first' => 'u', 'last' => 'u', 'prev' => null, 'next' => null],
            'meta' => ['current_page' => 1, 'from' => null, 'last_page' => 1, 'links' => [['url' => null, 'label' => '1', 'active' => true]], 'path' => 'p', 'per_page' => 15, 'to' => null, 'total' => 0],
        ];
        $matches = fn (array $tags) => fn () => expect(['tags' => $tags, 'more' => null])->toMatchType(PagListResource::class);

        $matches($page)();

        $bad = $page;
        $bad['data'] = [['nope' => 1]];
        $bad['meta']['bonus'] = 1;
        unset($bad['links']['next']);

        expect($matches($bad))->toThrow(ExpectationFailedException::class, 'tags.data[0].label: missing key');
        expect($matches($bad))->toThrow(ExpectationFailedException::class, 'tags.meta.bonus: extra key');
        expect($matches($bad))->toThrow(ExpectationFailedException::class, 'tags.links.next: missing key');
    });
});

describe('matcher enum literals', function () {
    beforeEach(function () {
        TypeMatcher::flush();
        config(['types-generator.sources' => [__DIR__.'/../Fixtures/Quote']]);
        $this->problems = fn (array $value): array => app(TypeMatcher::class)->problems($value, 'Quote');
    });

    it('accepts an int enum value and rejects the same digits as a string', function () {
        expect(($this->problems)(['q' => 'plain', 'n' => 1]))->toBe([])
            ->and(($this->problems)(['q' => 'plain', 'n' => '1']))->not->toBe([]);
    });

    it('compares a string value with an apostrophe against the unescaped case', function () {
        expect(($this->problems)(['q' => "it's", 'n' => 2]))->toBe([])
            ->and(($this->problems)(['q' => 'its', 'n' => 2]))->not->toBe([]);
    });
});

describe('forgotten type key', function () {
    it('skips a nested array that only holds isArray, optional or nullable', function () {
        $parser = new StructureParser;

        $parsed = $parser->parse(['id' => 'string', 'broken' => ['nullable' => true, 'optional' => true]], []);

        expect($parsed)->toHaveKey('id')->not->toHaveKey('broken')
            ->and($parser->pullSkippedKeys())->toBe([['key' => 'broken', 'reason' => "a definition needs a 'type' key"]]);
    });

    it('still reads a shape that has one more key', function () {
        $parsed = (new StructureParser)->parse(['box' => ['nullable' => 'string', 'size' => 'number']], []);

        expect($parsed['box']['type'])->toBe('{ nullable: string; size: number; }');
    });
});

describe('output path', function () {
    it('reads the output path from config on every run', function () {
        config(['types-generator.sources' => [__DIR__.'/../Fixtures/Local'], 'types-generator.generation.generate_index' => false]);
        $first = 'types-generator-test-'.uniqid();
        $second = 'types-generator-test-'.uniqid();
        $service = app(SimpleTypeGeneratorService::class);

        config(['types-generator.output.base_path' => $first]);
        $service->generateTypes();
        config(['types-generator.output.base_path' => $second]);
        $service->generateTypes();

        $inFirst = glob(base_path($first).'/*.ts');
        $inSecond = glob(base_path($second).'/*.ts');
        File::deleteDirectory(base_path($first));
        File::deleteDirectory(base_path($second));

        expect($inFirst)->not->toBeEmpty()->and($inSecond)->toHaveCount(count($inFirst));
    });
});

describe('commands', function () {
    it('registers generate and stats only', function () {
        $names = array_keys(Artisan::all());

        expect(array_values(array_filter($names, fn (string $n): bool => str_starts_with($n, 'types:'))))->toEqualCanonicalizing(['types:generate', 'types:stats']);
    });

    it('counts the declared types', function () {
        config(['types-generator.sources' => [__DIR__.'/../Fixtures/Local']]);

        expect(Artisan::call('types:stats'))->toBe(0)
            ->and(Artisan::output())->toContain('Total types:')->toContain('properties');
    });
});
