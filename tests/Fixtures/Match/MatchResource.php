<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Match;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'MatchEvent',
    structure: [
        'id' => 'string',
        'capacity' => 'number|null',
        'note' => ['type' => 'string', 'optional' => true],
        'active' => 'boolean',
        'host' => 'MatchHost',
        'tags' => 'MatchTag[]',
    ],
    types: [
        'MatchHost' => ['name' => 'string'],
        'MatchTag' => ['label' => 'string'],
    ]
)]
class MatchResource {}
