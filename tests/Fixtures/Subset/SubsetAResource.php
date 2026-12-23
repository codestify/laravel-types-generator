<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Subset;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'SubsetA',
    structure: ['shared' => 'Shared'],
    types: ['Shared' => ['id' => 'string', 'name' => 'string']]
)]
class SubsetAResource {}
