<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Match;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'MatchExtras',
    structure: [
        'at' => 'string',
        'blob' => 'any',
        'options' => 'string[]|null',
        'mode' => "'a|b'|'c'",
        'pair' => '(MatchHost|MatchTag)[]',
        'record' => 'Record<string, number>',
    ],
)]
class MatchExtrasResource {}
