<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class TicketResource
{
    #[GenerateTypes(
        name: 'Ticket',
        structure: [
            'id' => 'string',
            'ticket_number' => 'string',
            'status' => 'number',
            'attendeeName' => ['type' => 'string', 'nullable' => true],
            'attendeeEmail' => ['type' => 'string', 'nullable' => true],
            'isCheckedIn' => 'boolean',
            'checkedInAt' => ['type' => 'string', 'nullable' => true],
            'event_participant' => ['type' => 'TicketEventParticipant', 'nullable' => true],
            'ticket_type' => ['type' => 'DistributionTicketType', 'nullable' => true],
            'distribution_token' => ['type' => 'string', 'nullable' => true],
            'distribution_sent_to' => ['type' => 'string', 'nullable' => true],
            'distribution_sent_at' => ['type' => 'string', 'nullable' => true],
            'distribution_expires_at' => ['type' => 'string', 'nullable' => true],
        ],
        group: 'orders'
    )]
    public function toArray(): array
    {
        return [];
    }
}
