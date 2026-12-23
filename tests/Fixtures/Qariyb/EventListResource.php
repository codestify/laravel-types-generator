<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'Event',
    structure: [
        'id' => 'string',
        'title' => 'string',
        'description' => 'string',
        'summary' => 'string',
        'coverImage' => 'string',
        'date' => 'string',
        'time' => 'string',
        'endDate' => 'string|null',
        'endTime' => 'string|null',
        'location' => 'string',
        'locationType' => 'string',
        'slug' => 'string',
        'state' => 'string',
        'visibility' => 'string',
        'pricing_model' => 'string',
        'currency' => 'string',
        'category' => ['type' => 'string', 'nullable' => true, 'optional' => true],
        'attendees' => 'number',
        'capacity' => 'number|null',
        'revenue' => 'number',
        'hasTickets' => 'boolean',
        'venue_name' => ['type' => 'string', 'nullable' => true, 'optional' => true],
        'address' => ['type' => 'Address', 'nullable' => true, 'optional' => true],
        'features' => ['type' => 'Feature[]', 'nullable' => true, 'optional' => true],
        'organization' => ['type' => 'EventOrganization', 'nullable' => true, 'optional' => true],
        'is_online' => 'boolean',
        'is_featured' => 'boolean',
        'max_attendees' => 'number|null',
        'view_count' => 'number',
        'start_date' => 'string',
        'end_date' => 'string|null',
        'start_time' => 'string|null',
        'end_time' => 'string|null',
        'is_external_event' => 'boolean',
        'external_registration_url' => 'string|null',
        'price_display' => 'string',
        'timezone' => 'string|null',
        'start_datetime_utc' => 'string|null',
        'has_started' => 'boolean',
        'has_ended' => 'boolean',
    ],
    types: [
        'Address' => [
            'line1' => 'string|null',
            'line2' => 'string|null',
            'city' => 'string|null',
            'state' => 'string|null',
            'country' => 'string|null',
            'postal_code' => 'string|null',
            'location_name' => 'string|null',
            'latitude' => 'number|null',
            'longitude' => 'number|null',
        ],
        'Feature' => [
            'id' => 'string',
            'name' => 'string',
            'icon' => 'string|null',
        ],
        'EventOrganization' => [
            'id' => 'string',
            'name' => 'string',
            'logo' => 'string|null',
        ],
    ],
    group: 'events'
)]
class EventListResource {}
