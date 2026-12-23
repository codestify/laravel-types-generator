<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class OrderItemResource
{
    #[GenerateTypes(
        name: 'OrderItem',
        structure: [
            'name' => 'string',
            'quantity' => 'number',
            'unitPrice' => 'number',
            'totalPrice' => 'number',
            'ticketType' => 'TicketType',
        ],
        group: 'orders'
    )]
    public function toArray(): array
    {
        return [];
    }
}
