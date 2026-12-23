<?php

use Codemystify\TypesGenerator\Services\SimpleTypeGeneratorService;

function qariybFixtureDirectory(): string
{
    return __DIR__.'/../Fixtures/Qariyb';
}

function qariybGeneratedFiles(string $outputPath): array
{
    config([
        'types-generator.sources' => [qariybFixtureDirectory()],
        'types-generator.aggregation.extract_common_types' => false,
        'types-generator.generation.generate_index' => false,
        'types-generator.generation.include_comments' => true,
        'types-generator.generation.include_readonly' => false,
        'types-generator.generation.strict_types' => true,
        'types-generator.files.naming_pattern' => 'kebab-case',
        'types-generator.files.extension' => 'ts',
        'types-generator.files.add_header_comment' => true,
        'types-generator.files.formatter' => null,
        'types-generator.output.base_path' => $outputPath,
    ]);

    ob_start();
    $results = app(SimpleTypeGeneratorService::class)->generateTypes(['extract_common' => false, 'dry_run' => true]);
    ob_end_clean();

    $files = [];
    foreach ($results as $result) {
        $files[basename($result['path'])] = $result['content'];
    }
    ksort($files);

    return $files;
}

function qariybCollisionWarnings(): array
{
    return app(SimpleTypeGeneratorService::class)->getCollisionWarnings();
}

function qariybExpectedFiles(): array
{
    $files = [];
    foreach (glob(qariybFixtureDirectory().'/expected/*.ts') as $path) {
        $files[basename($path)] = file_get_contents($path);
    }
    ksort($files);

    return $files;
}

describe('Qariyb golden output', function () {
    it('emits exactly the 36 files Qariyb emits', function () {
        $generated = qariybGeneratedFiles($this->tempDir.'/output');

        expect(array_keys($generated))->toBe(array_keys(qariybExpectedFiles()))
            ->and($generated)->toHaveCount(36);
    });

    it('emits byte-identical content for every file', function () {
        $generated = qariybGeneratedFiles($this->tempDir.'/output');

        foreach (qariybExpectedFiles() as $name => $expected) {
            expect($generated[$name] ?? null)->toBe($expected, $name);
        }
    });

    it('reports the one known collision, naming event.ts as the original', function () {
        qariybGeneratedFiles($this->tempDir.'/output');

        expect(qariybCollisionWarnings())->toBe([
            "Type collision detected for 'EventOrganization':\n"
            ."   - Original definition in: event\n"
            ."   - Conflicting definitions in: single-event\n"
            .'   Consider renaming the type in one of the files to avoid conflicts.',
        ]);
    });
});
