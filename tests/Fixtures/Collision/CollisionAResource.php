<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Collision;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'CollisionA',
    structure: ['shared' => 'Shared'],
    types: ['Shared' => ['id' => 'string']]
)]
class CollisionAResource {}
