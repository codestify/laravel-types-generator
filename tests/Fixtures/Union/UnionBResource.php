<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Union;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'UnionB',
    structure: ['mixed' => 'string|Badge', 'list' => 'Badge[]|null', 'generic' => 'Record<string, Badge>', 'grouped' => '(Badge|string)[]'],
    types: []
)]
class UnionBResource {}
