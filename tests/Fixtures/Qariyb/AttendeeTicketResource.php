<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class AttendeeTicketResource
{
    #[GenerateTypes(
        name: 'AttendeeTicket',
        structure: [
            'id' => 'string',
            'ticketNumber' => 'string',
            'eventTitle' => 'string',
            'eventDate' => 'string',
            'eventTime' => 'string',
            'eventLocation' => 'string',
            'ticketType' => 'string',
            'price' => 'number',
            'currency' => 'string',
            'status' => 'string',
            'qrCode' => ['type' => 'string', 'nullable' => true],
            'eventId' => 'string',
            'isOnline' => 'boolean',
            'eventStartTime' => ['type' => 'string', 'nullable' => true],
            'virtualPlatform' => ['type' => 'string', 'nullable' => true],
        ],
        group: 'attendee'
    )]
    public function toArray(): array
    {
        return [];
    }
}
