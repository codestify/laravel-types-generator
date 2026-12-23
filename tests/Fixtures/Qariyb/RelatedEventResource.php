<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class RelatedEventResource
{
    #[GenerateTypes(
        name: 'EventCard',
        structure: [
            'id' => 'string',
            'title' => 'string',
            'description' => 'string',
            'image' => 'string',
            'date' => 'string',
            'time' => 'string',
            'location' => 'string',
            'category' => 'string',
            'slug' => 'string',
            'price' => 'number',
            'currency' => 'string',
            'attendees' => 'number',
            'organizer' => 'RelatedEventOrganizer',
            'features' => 'EventCardFeature[]',
            'isFeatured' => 'boolean',
            'url' => 'string',
        ],
        types: [
            'RelatedEventOrganizer' => [
                'name' => 'string',
                'image' => ['type' => 'string', 'nullable' => true],
            ],
            'EventCardFeature' => [
                'id' => 'string',
                'name' => 'string',
                'slug' => 'string',
                'icon' => ['type' => 'string', 'nullable' => true],
            ],
        ],
        group: 'events'
    )]
    public function toArray(): array
    {
        return [];
    }
}
