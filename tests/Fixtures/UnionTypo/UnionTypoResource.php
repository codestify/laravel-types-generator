<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\UnionTypo;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'UnionTypo',
    structure: ['mixed' => 'Ownr|string', 'maybe' => 'Ownr|null', 'generic' => 'Array<Ownr>'],
    types: []
)]
class UnionTypoResource {}
