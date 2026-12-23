<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\SameFile;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'SameFile',
    structure: ['id' => 'string'],
    types: ['Shared' => ['id' => 'string', 'extra' => 'number']]
)]
class SameFileBResource {}
