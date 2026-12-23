<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Grammar;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'GrammarEvent',
    structure: [
        'id' => 'string',
        'tags?' => GrammarTagResource::class.'[]',
        'owner' => GrammarTagResource::class.'|null',
        'status' => GrammarStatus::class,
        'levels' => GrammarLevel::class.'[]',
        'address' => ['line1' => 'string', 'city' => 'string|null', 'geo?' => ['lat' => 'number']],
        'places' => ['type' => ['name' => 'string'], 'isArray' => true],
    ]
)]
class GrammarEventResource {}
