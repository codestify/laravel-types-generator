<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class RecipientStatsResource
{
    #[GenerateTypes(
        name: 'RecipientStats',
        structure: [
            'total_attendees' => 'number',
            'total_speakers' => 'number',
            'total_volunteers' => 'number',
            'total_staff' => 'number',
        ],
        group: 'announcements'
    )]
    public function toArray(): array
    {
        return [];
    }
}
