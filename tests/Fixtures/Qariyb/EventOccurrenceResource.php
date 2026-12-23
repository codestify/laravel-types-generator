<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'EventOccurrence',
    structure: [
        'id' => 'string',
        'occurrence_number' => 'number',
        'start_date' => 'string',
        'end_date' => ['type' => 'string', 'nullable' => true],
        'start_time' => ['type' => 'string', 'nullable' => true],
        'end_time' => ['type' => 'string', 'nullable' => true],
        'formatted_date' => 'string',
        'formatted_time_range' => 'string',
        'status' => 'string',
        'status_label' => 'string',
        'status_color' => 'string',
        'is_modified' => 'boolean',
        'modified_fields' => ['type' => 'string[]', 'nullable' => true],
        'max_attendees' => ['type' => 'number', 'nullable' => true],
        'is_past' => 'boolean',
        'is_today' => 'boolean',
        'is_active' => 'boolean',
        'registration_count' => 'number',
        'metadata' => ['type' => 'object', 'nullable' => true],
    ],
    group: 'common'
)]
class EventOccurrenceResource {}
