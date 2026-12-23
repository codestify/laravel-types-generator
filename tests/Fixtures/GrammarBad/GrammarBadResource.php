<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\GrammarBad;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'GrammarBad',
    structure: [
        'id' => 'string',
        'missing' => 'Codemystify\\TypesGenerator\\Tests\\Fixtures\\GrammarBad\\Nope',
        'bare' => GrammarBare::class,
        'plain' => GrammarPlain::class,
    ]
)]
class GrammarBadResource {}
