<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'EventFeature',
    structure: [
        'id' => 'string',
        'name' => 'string',
        'slug' => 'string',
        'description' => 'string',
        'icon' => 'string',
        'value' => ['type' => 'boolean', 'nullable' => true, 'optional' => true],
    ],
    group: 'events'
)]
class EventFeatureResource {}
