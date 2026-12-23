<?php

use Codemystify\TypesGenerator\Attributes\GenerateTypes;
use Codemystify\TypesGenerator\Services\SimpleTypeGeneratorService;
use Codemystify\TypesGenerator\Services\StructureParser;
use Codemystify\TypesGenerator\Services\TypeScriptGenerator;

describe('Basic Package Test', function () {
    it('package services can be instantiated', function () {
        expect(app(StructureParser::class))
            ->toBeInstanceOf(StructureParser::class);

        expect(app(TypeScriptGenerator::class))
            ->toBeInstanceOf(TypeScriptGenerator::class);

        expect(app(SimpleTypeGeneratorService::class))
            ->toBeInstanceOf(SimpleTypeGeneratorService::class);
    });

    it('attribute works correctly', function () {
        $attribute = new GenerateTypes(
            name: 'TestType',
            structure: ['id' => 'string'],
        );

        expect($attribute->name)->toBe('TestType')
            ->and($attribute->structure)->toBe(['id' => 'string']);
    });
});
