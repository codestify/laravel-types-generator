<?php

namespace Codemystify\TypesGenerator\Console;

use Codemystify\TypesGenerator\Services\SimpleTypeGeneratorService;
use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class GenerateTypesCommand extends Command
{
    protected $signature = 'types:generate 
                           {--group= : Generate specific group only}
                           {--no-common : Disable intelligent common types extraction}
                           {--dry-run : Show what would be generated}
                           {--stats : Show detailed analysis statistics}';

    protected $description = 'Generate TypeScript types with intelligent analysis and common type extraction';

    public function __construct(
        private SimpleTypeGeneratorService $typeGeneratorService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $options = [
            'group' => $this->option('group'),
            'extract_common' => $this->option('no-common') ? false : config('types-generator.aggregation.extract_common_types', true),
            'dry_run' => $this->option('dry-run'),
        ];

        $this->info('🚀 Starting intelligent type generation...');

        try {
            $results = $this->typeGeneratorService->generateTypes($options);

            foreach ($this->typeGeneratorService->getConflictWarnings() as $warning) {
                foreach (explode("\n", "⚠️  {$warning}") as $line) {
                    $this->warn($line);
                }
            }

            if ($this->displayUnknownTypes()) {
                return Command::FAILURE;
            }

            if ($options['dry_run']) {
                $this->info('Dry run - showing what would be generated:');
                $this->displayDryRunResults($results);
                $this->removeStaleFiles($results, true);
            } else {
                $this->displayResults($results);
                $this->removeStaleFiles($results, false);
                $this->formatWrittenFiles($results);

                $this->info("\n📁 Simple type generation completed:");
                $this->info('  ✓ Individual types generated');

                if (config('types-generator.generation.generate_index', true)) {
                    $this->info('  ✓ Index file generated with exports');
                }

                if ($this->option('stats')) {
                    $this->displayAnalysisStats();
                }
            }

            $this->displaySkippedKeys();

            $this->info("\n🎉 Type generation completed successfully!");
            $outputPath = config('types-generator.output.base_path');
            $this->info("📁 All types available in: {$outputPath}/");

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('❌ Type generation failed: '.$e->getMessage());

            if ($this->output->isVerbose()) {
                $this->error($e->getTraceAsString());
            }

            return Command::FAILURE;
        }
    }

    /**
     * @param  array<int, array{path: string}>  $results
     */
    private function removeStaleFiles(array $results, bool $dryRun): void
    {
        if ($this->option('group')) {
            return;
        }

        foreach ($this->typeGeneratorService->staleFiles($results) as $path) {
            if (! $dryRun && ! @unlink($path)) {
                $this->warn('Could not delete stale file: '.basename($path));

                continue;
            }

            $this->info(($dryRun ? 'Would delete stale file: ' : 'Deleted stale file: ').basename($path));
        }
    }

    private function displayUnknownTypes(): bool
    {
        $unknownTypes = $this->typeGeneratorService->getUnknownTypes();

        foreach ($unknownTypes as $unknown) {
            $this->error("❌ {$unknown['class']} — key '{$unknown['key']}' in {$unknown['name']} uses unknown type '{$unknown['type']}'");
        }

        return ! empty($unknownTypes);
    }

    private function displaySkippedKeys(): void
    {
        foreach ($this->typeGeneratorService->getSkippedKeys() as $skipped) {
            $this->warn("⚠ {$skipped['class']} — key '{$skipped['key']}' skipped in {$skipped['name']}: {$skipped['reason']}");
        }
    }

    /**
     * @param  array<int, array{path: string}>  $results
     */
    private function formatWrittenFiles(array $results): void
    {
        $formatter = config('types-generator.files.formatter');

        if (empty($results) || ! is_string($formatter) || trim($formatter) === '') {
            return;
        }

        $paths = implode(' ', array_map(fn (array $result): string => escapeshellarg($result['path']), $results));
        $process = Process::fromShellCommandline("{$formatter} {$paths}", function_exists('base_path') ? base_path() : getcwd());
        $process->setTimeout(120);
        $process->run();

        if (! $process->isSuccessful()) {
            $this->warn('⚠ Formatter failed, files left as generated: '.trim($process->getErrorOutput() ?: $process->getOutput()));

            return;
        }

        $this->info('✓ Formatted '.count($results).' files with: '.$formatter);
    }

    private function displayResults(array $results): void
    {
        if (empty($results)) {
            $this->warn('No types were generated. Make sure you have #[GenerateTypes] attributes in your code.');

            return;
        }

        $this->info('📝 Generated '.count($results).' TypeScript types:');

        $groupedResults = [];
        foreach ($results as $result) {
            $groupedResults[$result['file_type']][] = $result;
        }

        foreach ($groupedResults as $fileType => $typeResults) {
            $this->line("  📂 {$fileType}: ".count($typeResults).' types');
            foreach ($typeResults as $result) {
                $this->line("    ✓ {$result['name']}");
            }
        }
    }

    private function displayAnalysisStats(): void
    {
        $this->info("\n📊 Analysis Statistics:");

        $threshold = config('types-generator.aggregation.similarity_threshold', 0.75);
        $minOccurrence = config('types-generator.aggregation.minimum_occurrence', 2);

        $this->line("  • Similarity threshold: {$threshold}");
        $this->line("  • Minimum occurrence: {$minOccurrence}");
        $fileExtension = config('types-generator.files.extension', 'ts');
        $this->line('  • Common types file: '.config('types-generator.aggregation.commons_file_name', 'common').'.'.$fileExtension);
        $this->line('  • Index file: '.config('types-generator.aggregation.index_file_name', 'index').'.'.$fileExtension);
    }

    private function displayDryRunResults(array $results): void
    {
        if (empty($results)) {
            $this->warn('No types would be generated.');

            return;
        }

        $this->info('Would generate '.count($results).' TypeScript types:');

        foreach ($results as $result) {
            $this->line("  → {$result['name']} ({$result['file_type']}) -> {$result['path']}");

            if ($this->output->isVerbose()) {
                $this->line('    Content preview:');
                $lines = explode("\n", $result['content']);
                foreach (array_slice($lines, 0, 5) as $line) {
                    $this->line('      '.$line);
                }
                if (count($lines) > 5) {
                    $this->line('      ...');
                }
                $this->line('');
            }
        }
    }
}
