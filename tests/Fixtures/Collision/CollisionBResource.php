<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Collision;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'CollisionB',
    structure: ['shared' => 'Shared'],
    types: ['Shared' => ['id' => 'string']]
)]
class CollisionBResource {}
