<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class OrderResource
{
    #[GenerateTypes(
        name: 'Order',
        structure: [
            'id' => 'string',
            'orderNumber' => 'string',
            'status' => 'string',
            'totalAmount' => 'number',
            'subTotal' => 'number',
            'currency' => 'string',
            'billingEmail' => 'string',
            'billingName' => 'string',
            'paidAt' => ['type' => 'string', 'nullable' => true],
            'createdAt' => 'string',
            'orderItems' => ['type' => 'OrderItem[]', 'optional' => true],
            'tickets' => ['type' => 'Ticket[]', 'optional' => true],
            'approval' => ['type' => 'OrderApprovalInfo', 'nullable' => true, 'optional' => true],
            'networking_enabled' => ['type' => 'boolean', 'optional' => true],
            'profile_status' => ['type' => 'string', 'optional' => true],
            'discountCode' => ['type' => 'OrderDiscountCode', 'nullable' => true, 'optional' => true],
            'discountAmount' => ['type' => 'number', 'nullable' => true, 'optional' => true],
        ],
        types: [
            'OrderApprovalInfo' => [
                'status' => 'string',
                'approved_at' => ['type' => 'string', 'nullable' => true],
                'notes' => ['type' => 'string', 'nullable' => true],
            ],
            'OrderDiscountCode' => [
                'code' => 'string',
                'type' => 'string',
                'formattedValue' => 'string',
            ],
        ],
        group: 'orders'
    )]
    public function toArray(): array
    {
        return [];
    }
}
