<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Conflict;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'ConflictA',
    structure: ['shared' => 'Shared'],
    types: ['Shared' => ['id' => 'string']]
)]
class ConflictAResource {}
