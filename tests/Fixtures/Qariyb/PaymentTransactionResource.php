<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'PaymentTransaction',
    structure: [
        'id' => 'string',
        'type' => 'string',
        'amount' => 'number',
        'currency' => 'string',
        'status' => 'string',
        'platform_fee' => 'number',
        'provider_fee' => 'number',
        'net_amount' => 'number',
        'refundable_amount' => ['type' => 'number', 'nullable' => true],
        'created_at' => 'string',
        'provider_transaction_id' => 'string',
        'order' => ['type' => 'Order', 'optional' => true],
    ]
)]
class PaymentTransactionResource {}
