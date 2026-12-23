<?php

use Codemystify\TypesGenerator\Console\GenerateTypesCommand;
use Codemystify\TypesGenerator\Services\SimpleTypeGeneratorService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

describe('GenerateTypesCommand', function () {
    it('can be instantiated with dependencies', function () {
        $service = app(SimpleTypeGeneratorService::class);
        $command = new GenerateTypesCommand($service);

        expect($command)->toBeInstanceOf(GenerateTypesCommand::class);
    });

    it('has correct signature', function () {
        $service = app(SimpleTypeGeneratorService::class);
        $command = new GenerateTypesCommand($service);

        expect($command->getName())->toBe('types:generate');
    });

    it('exits 0 and writes files when common type extraction is on', function () {
        $relativeOutput = 'types-generator-test-'.uniqid();
        config([
            'types-generator.sources' => [__DIR__.'/../Fixtures/Grouped'],
            'types-generator.aggregation.extract_common_types' => true,
            'types-generator.output.base_path' => $relativeOutput,
        ]);

        $exitCode = Artisan::call('types:generate');
        $written = glob(base_path($relativeOutput).'/*.ts');
        File::deleteDirectory(base_path($relativeOutput));

        expect($exitCode)->toBe(0)->and($written)->not->toBeEmpty();
    });
});
