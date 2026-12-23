<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'TicketEventParticipant',
    structure: [
        'user_id' => ['type' => 'number', 'nullable' => true],
        'user' => ['type' => 'object', 'nullable' => true],
        'guest_email' => ['type' => 'string', 'nullable' => true],
        'guest_name' => ['type' => 'string', 'nullable' => true],
    ],
    group: 'orders'
)]
class TicketEventParticipantResource {}
