<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class FeaturedEventResource
{
    #[GenerateTypes(
        name: 'FeaturedEvent',
        structure: [
            'id' => 'string',
            'title' => 'string',
            'summary' => 'string',
            'image_url' => ['type' => 'string', 'optional' => true],
            'slug' => 'string',
            'date' => 'string',
            'is_featured' => 'boolean',
            'time' => 'string',
            'location' => 'string',
            'category' => 'string',
            'categorySlug' => 'string',
            'price' => 'number',
            'attendees' => 'number',
            'organizer' => 'object',
            'isFeatured' => 'boolean',
            'url' => 'string',
            'start_date' => 'string',
            'start_date_full' => 'string',
            'end_date' => 'string|null',
            'city' => 'string|null',
            'is_free' => 'boolean',
            'currency' => 'string',
            'pricing_model' => 'number',
            'is_external_event' => 'boolean',
            'external_registration_url' => 'string|null',
            'timezone' => 'string',
            'start_datetime_utc' => 'string',
            'end_datetime_utc' => 'string|null',
            'calendar_badge' => 'CalendarBadge',
        ],
        group: 'events'
    )]
    public function toArray(): array
    {
        return [];
    }
}
