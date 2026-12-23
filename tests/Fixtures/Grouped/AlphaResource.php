<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Grouped;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'Alpha',
    structure: [
        'id' => 'string',
        'child' => 'BetaChild',
        'inline' => [],
    ],
    group: 'alpha'
)]
class AlphaResource {}
