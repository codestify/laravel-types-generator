<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class OverviewTicketTypeResource
{
    #[GenerateTypes(
        name: 'OverviewTicketType',
        structure: [
            'id' => 'string',
            'name' => 'string',
            'price' => 'number',
            'quantity' => ['type' => 'number', 'nullable' => true],
            'sold' => 'number',
            'available' => ['type' => 'number', 'nullable' => true],
            'description' => ['type' => 'string', 'nullable' => true],
            'sale_start_date' => ['type' => 'string', 'nullable' => true],
            'sale_end_date' => ['type' => 'string', 'nullable' => true],
            'min_per_order' => 'number',
            'max_per_order' => 'number',
            'is_active' => 'boolean',
            'booked' => 'number',
            'awaiting' => 'number',
            'left' => ['type' => 'number', 'nullable' => true],
            'refunded' => 'number',
            'cancelled' => 'number',
            'sales_gross' => ['type' => 'number', 'nullable' => true],
            'status' => 'string',
            'is_free' => 'boolean',
        ],
        group: 'overview'
    )]
    public function toArray(): array
    {
        return [];
    }
}
