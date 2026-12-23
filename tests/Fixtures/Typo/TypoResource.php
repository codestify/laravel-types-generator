<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Typo;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'Typo',
    structure: [
        'id' => 'string',
        'owner' => 'Ownr',
    ],
    types: [
        'Owner' => ['id' => 'string'],
    ]
)]
class TypoResource {}
