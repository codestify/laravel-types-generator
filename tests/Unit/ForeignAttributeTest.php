<?php

use Codemystify\TypesGenerator\Services\SimpleTypeGeneratorService;

it('ignores a GenerateTypes attribute from another package', function () {
    config(['types-generator.sources' => [__DIR__.'/../Fixtures/Foreign']]);

    $results = app(SimpleTypeGeneratorService::class)->generateTypes(['extract_common' => false, 'dry_run' => true]);

    expect($results)->toBe([]);
});
