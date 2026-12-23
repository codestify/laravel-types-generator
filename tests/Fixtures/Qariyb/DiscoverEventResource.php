<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class DiscoverEventResource
{
    #[GenerateTypes(
        name: 'DiscoverEvent',
        structure: [
            'id' => 'string',
            'title' => 'string',
            'description' => 'string',
            'summary' => 'string',
            'image_url' => ['type' => 'string', 'optional' => true],
            'date' => 'string',
            'slug' => 'string',
            'is_featured' => 'boolean',
            'time' => 'string',
            'location' => 'string',
            'category' => 'object',
            'price' => 'number|null',
            'attendees' => 'number',
            'url' => 'string',
            'start_date' => 'string',
            'start_date_full' => 'string',
            'end_date' => 'string|null',
            'city' => ['type' => 'string', 'nullable' => true, 'optional' => true],
            'is_free' => 'boolean',
            'currency' => 'string',
            'pricing_model' => 'number',
            'is_external_event' => 'boolean',
            'external_registration_url' => 'string|null',
            'price_display' => 'string',
            'is_online' => 'boolean',
            'timezone' => 'string',
            'start_datetime_utc' => 'string',
            'end_datetime_utc' => 'string|null',
            'display_date' => 'string',
            'display_range' => 'string|null',
            'calendar_badge' => 'CalendarBadge',
            'is_today' => 'boolean',
            'is_tomorrow' => 'boolean',
            'days_away' => 'number',
            'user_timezone_time' => 'string|null',
            'user_timezone_date' => 'string|null',
            'needs_timezone_conversion' => 'boolean',
            'has_started' => 'boolean',
        ],
        types: [
            'CalendarBadge' => [
                'month' => 'string',
                'day' => 'string',
                'month_full' => 'string',
                'weekday' => 'string',
            ],
        ],
        group: 'events'
    )]
    public function toArray(): array
    {
        return [];
    }
}
