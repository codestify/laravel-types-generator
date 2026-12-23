<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class EventInvitationResource
{
    #[GenerateTypes(
        name: 'EventInvitation',
        structure: [
            'name' => 'string',
            'email' => 'string',
            'status' => 'string',
            'invited_at' => 'string|null',
            'spot_reserved' => 'boolean',
            'reserved_ticket_type_name' => 'string|null',
        ],
        group: 'attendees'
    )]
    public function toArray(): array
    {
        return [];
    }
}
