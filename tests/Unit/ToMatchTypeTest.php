<?php

use Codemystify\TypesGenerator\Testing\TypeMatcher;
use Codemystify\TypesGenerator\Tests\Fixtures\Match\MatchExtrasResource;
use Codemystify\TypesGenerator\Tests\Fixtures\Match\MatchResource;
use Codemystify\TypesGenerator\Tests\Fixtures\Match\MatchTypoResource;
use PHPUnit\Framework\ExpectationFailedException;

beforeEach(function () {
    TypeMatcher::register();
    config(['types-generator.sources' => [__DIR__.'/../Fixtures/Match']]);
    $this->valid = [
        'id' => 'abc',
        'capacity' => null,
        'active' => true,
        'host' => ['name' => 'Ali'],
        'tags' => [['label' => 'a'], ['label' => 'b']],
    ];
});

it('passes a matching array, with nullable and optional keys', function () {
    expect($this->valid)->toMatchType(MatchResource::class)
        ->and(array_merge($this->valid, ['capacity' => 10, 'note' => 'hi', 'tags' => []]))->toMatchType('MatchEvent');
});

it('reports a missing key', function () {
    unset($this->valid['id']);

    expect(fn () => expect($this->valid)->toMatchType(MatchResource::class))
        ->toThrow(ExpectationFailedException::class, 'id: missing key');
});

it('reports an extra key', function () {
    expect(fn () => expect($this->valid + ['bonus' => 1])->toMatchType(MatchResource::class))
        ->toThrow(ExpectationFailedException::class, 'bonus: extra key');
});

it('reports a wrong scalar type and null on a non-nullable key', function () {
    $this->valid['active'] = 'yes';
    $this->valid['id'] = null;

    expect(fn () => expect($this->valid)->toMatchType(MatchResource::class))
        ->toThrow(ExpectationFailedException::class, 'active: expected boolean, got string');
    expect(fn () => expect($this->valid)->toMatchType(MatchResource::class))
        ->toThrow(ExpectationFailedException::class, 'id: expected string, got null');
});

it('checks a nested named type with the key path', function () {
    $this->valid['host'] = ['name' => 5, 'extra' => 1];

    expect(fn () => expect($this->valid)->toMatchType(MatchResource::class))
        ->toThrow(ExpectationFailedException::class, 'host.name: expected string, got int');
});

it('checks every item of an array of a named type', function () {
    $this->valid['tags'] = [['label' => 'a'], ['nope' => 1]];

    expect(fn () => expect($this->valid)->toMatchType(MatchResource::class))
        ->toThrow(ExpectationFailedException::class, 'tags[1].label: missing key');
});

describe('extra type forms', function () {
    beforeEach(function () {
        $this->extras = [
            'at' => 'x',
            'blob' => null,
            'options' => null,
            'mode' => 'a|b',
            'pair' => [['name' => 'Ali'], ['label' => 'a']],
            'record' => ['k' => 1],
        ];
    });

    it('accepts null for any, null for string[]|null, a literal containing a bar and a mixed list', function () {
        expect($this->extras)->toMatchType(MatchExtrasResource::class)
            ->and(array_merge($this->extras, ['options' => ['a'], 'mode' => 'c']))->toMatchType('MatchExtras');
    });

    it('rejects a non-list for string[]|null and a wrong list item', function () {
        expect(fn () => expect(array_merge($this->extras, ['options' => 'garbage']))->toMatchType(MatchExtrasResource::class))
            ->toThrow(ExpectationFailedException::class, 'options: expected string[], got string');
        expect(fn () => expect(array_merge($this->extras, ['options' => [1]]))->toMatchType(MatchExtrasResource::class))
            ->toThrow(ExpectationFailedException::class, 'options[0]: expected string, got int');
    });

    it('checks each item of (A|B)[] and a bar-containing literal', function () {
        expect(fn () => expect(array_merge($this->extras, ['pair' => [['bad' => 1]]]))->toMatchType(MatchExtrasResource::class))
            ->toThrow(ExpectationFailedException::class, 'pair[0]: expected MatchHost|MatchTag');
        expect(fn () => expect(array_merge($this->extras, ['mode' => 'a']))->toMatchType(MatchExtrasResource::class))
            ->toThrow(ExpectationFailedException::class, 'mode: expected');
    });

    it('checks the outer shape of Record', function () {
        expect(fn () => expect(array_merge($this->extras, ['record' => 'x']))->toMatchType(MatchExtrasResource::class))
            ->toThrow(ExpectationFailedException::class, 'record: expected Record');
    });

    it('rejects an unknown type name', function () {
        expect(fn () => expect(['item' => 'x'])->toMatchType(MatchTypoResource::class))
            ->toThrow(ExpectationFailedException::class, "item: unknown type 'Itme'");
    });

    it('normalises Carbon and JsonSerializable values to what the client receives', function () {
        $value = array_merge($this->extras, ['at' => Carbon\Carbon::parse('2026-01-01 10:00:00', 'UTC')]);

        expect($value)->toMatchType(MatchExtrasResource::class);
    });
});
