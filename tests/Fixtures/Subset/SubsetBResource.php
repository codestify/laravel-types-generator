<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Subset;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'SubsetB',
    structure: ['shared' => 'Shared'],
    types: ['Shared' => ['id' => 'string', 'extra' => 'number', 'name' => 'string', 'more' => 'boolean']]
)]
class SubsetBResource {}
