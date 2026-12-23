<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Union;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'UnionA',
    structure: ['id' => 'string'],
    types: ['Badge' => ['label' => 'string']]
)]
class UnionAResource {}
