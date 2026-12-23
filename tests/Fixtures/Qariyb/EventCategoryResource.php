<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Jdw5\Types\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'EventCategory',
    structure: [
        'id' => 'string',
        'name' => 'string',
        'slug' => 'string',
        'description' => '?string',
        'is_featured' => 'boolean',
    ]
)]
class EventCategoryResource {}
