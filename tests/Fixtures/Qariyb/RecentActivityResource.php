<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class RecentActivityResource
{
    #[GenerateTypes(
        name: 'RecentActivity',
        structure: [
            'id' => 'number',
            'type' => 'string',
            'description' => 'string',
            'created_at' => 'string',
            'user' => 'ActivityUser',
        ],
        types: [
            'ActivityUser' => [
                'name' => 'string',
                'email' => 'string',
            ],
        ],
        group: 'overview'
    )]
    public function toArray(): array
    {
        return [];
    }
}
