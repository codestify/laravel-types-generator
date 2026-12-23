<?php

namespace Codemystify\TypesGenerator\Console;

use Codemystify\TypesGenerator\Services\SimpleTypeGeneratorService;
use Codemystify\TypesGenerator\Services\StructureParser;
use Illuminate\Console\Command;

class StatsCommand extends Command
{
    protected $signature = 'types:stats';

    protected $description = 'Show how many types the attributes declare and which are largest';

    public function __construct(
        private SimpleTypeGeneratorService $typeGeneratorService,
        private StructureParser $structureParser
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $names = $this->typeGeneratorService->typeRegistry()->names();
            $sizes = [];

            foreach ($names as $name => $structure) {
                $sizes[$name] = count($this->structureParser->parse($structure, $names));
            }

            $this->structureParser->pullSkippedKeys();
            $this->structureParser->pullUnknownTypes();
            arsort($sizes);

            $this->info('Type Generation Statistics:');
            $this->line('Total types: '.count($sizes));
            $this->line("\nLargest types:");

            foreach (array_slice($sizes, 0, 5, true) as $name => $properties) {
                $this->line("  {$name}: {$properties} properties");
            }

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Stats calculation failed: '.$e->getMessage());

            return Command::FAILURE;
        }
    }
}
