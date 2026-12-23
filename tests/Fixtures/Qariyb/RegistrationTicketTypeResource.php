<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class RegistrationTicketTypeResource
{
    #[GenerateTypes(
        name: 'RegistrationTicketType',
        structure: [
            'id' => 'string',
            'name' => 'string',
            'price' => 'number',
            'quantity' => 'number',
            'sold' => 'number',
            'available' => ['type' => 'number', 'nullable' => true],
            'description' => ['type' => 'string', 'nullable' => true],
            'sale_start_date' => ['type' => 'string', 'nullable' => true],
            'sale_end_date' => ['type' => 'string', 'nullable' => true],
            'min_per_order' => 'number',
            'max_per_order' => 'number',
            'is_active' => 'boolean',
        ],
        group: 'registration'
    )]
    public function toArray(): array
    {
        return [];
    }
}
