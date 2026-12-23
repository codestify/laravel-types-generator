<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'EventCategory',
    structure: [
        'id' => 'string',
        'name' => 'string',
        'slug' => 'string',
        'description' => ['type' => 'string', 'nullable' => true],
        'is_featured' => 'boolean',
    ]
)]
class EventCategoryResource {}
