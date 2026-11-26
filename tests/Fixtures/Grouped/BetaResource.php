<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Grouped;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'Beta',
    structure: ['id' => 'string'],
    types: ['BetaChild' => ['id' => 'string']],
    group: 'beta'
)]
class BetaResource {}
