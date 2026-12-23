<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Conflict;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'ConflictC',
    structure: ['shared' => 'Shared'],
    types: []
)]
class ConflictCResource {}
