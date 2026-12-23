<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'Payout',
    structure: [
        'id' => 'string',
        'amount' => 'number',
        'currency' => 'string',
        'status' => 'string',
        'method' => 'string',
        'fee' => ['type' => 'number', 'nullable' => true],
        'created_at' => 'string',
        'arrival_date' => ['type' => 'string', 'nullable' => true],
        'completed_at' => 'string',
    ]
)]
class PayoutResource {}
