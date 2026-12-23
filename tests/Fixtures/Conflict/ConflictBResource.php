<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Conflict;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'ConflictB',
    structure: ['shared' => 'Shared'],
    types: ['Shared' => ['id' => 'number']]
)]
class ConflictBResource {}
