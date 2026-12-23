<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class TicketTypeResource
{
    #[GenerateTypes(
        name: 'TicketType',
        structure: [
            'id' => 'string',
            'name' => 'string',
            'description' => ['type' => 'string', 'nullable' => true],
            'price' => 'number',
            'features' => 'string[]',
            'available' => 'number',
            'total' => ['type' => 'number', 'nullable' => true],
            'minPerOrder' => 'number',
            'maxPerOrder' => 'number',
            'saleStart' => ['type' => 'string', 'nullable' => true],
            'saleEnd' => ['type' => 'string', 'nullable' => true],
            'isEarlyBird' => 'boolean',
        ],
        group: 'tickets'
    )]
    public function toArray(): array
    {
        return [];
    }
}
