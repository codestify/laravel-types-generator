<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'EventSessionItem',
    structure: [
        'id' => 'string',
        'time' => 'string',
        'activity' => 'string',
        'type' => 'string',
        'description' => ['type' => 'string', 'nullable' => true],
        'speaker' => ['type' => 'string', 'nullable' => true],
        'location' => ['type' => 'string', 'nullable' => true],
        'isPrayerBreak' => 'boolean',
        'prayerName' => ['type' => 'string', 'nullable' => true],
    ],
    group: 'common'
)]
class EventSessionItemResource {}
