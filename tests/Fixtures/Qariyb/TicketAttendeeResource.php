<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class TicketAttendeeResource
{
    #[GenerateTypes(
        name: 'TicketAttendee',
        structure: [
            'id' => 'string',
            'ticket_number' => 'string',
            'attendee' => 'AttendeeInfo',
            'ticket_type' => 'TicketTypeInfo',
            'order' => 'AttendeeOrderInfo',
            'check_in' => 'CheckInInfo',
            'status' => 'string',
            'created_at' => 'string',
            'participant' => 'ParticipantInfo',
            'phone' => ['type' => 'string', 'nullable' => true],
            'custom_answers' => ['type' => 'object', 'nullable' => true],
            'cancellation' => 'TicketCancellationInfo',
        ],
        types: [
            'AttendeeInfo' => [
                'name' => ['type' => 'string', 'nullable' => true],
                'email' => ['type' => 'string', 'nullable' => true],
                'avatar' => ['type' => 'string', 'nullable' => true],
            ],
            'TicketTypeInfo' => [
                'id' => 'string',
                'name' => 'string',
            ],
            'AttendeeOrderInfo' => [
                'id' => 'string',
                'ulid' => 'string',
                'orderNumber' => 'string',
                'totalAmount' => 'number',
                'ticketPrice' => 'number',
                'date' => 'string',
                'customAnswers' => ['type' => 'object', 'nullable' => true],
                'billingName' => 'string',
                'billingEmail' => 'string',
            ],
            'CheckInInfo' => [
                'is_checked_in' => 'boolean',
                'checked_in_at' => ['type' => 'string', 'nullable' => true],
                'checked_in_by' => ['type' => 'string', 'nullable' => true],
            ],
            'TicketCancellationInfo' => [
                'can_cancel' => 'boolean',
                'blocked_reason' => ['type' => 'string', 'nullable' => true],
                'cancelled_at' => ['type' => 'string', 'nullable' => true],
                'cancelled_by' => ['type' => 'string', 'nullable' => true],
                'reason' => ['type' => 'string', 'nullable' => true],
            ],
            'ParticipantInfo' => [
                'id' => ['type' => 'string', 'nullable' => true],
                'type' => ['type' => 'string', 'nullable' => true],
                'type_label' => ['type' => 'string', 'nullable' => true],
            ],
        ],
        group: 'manage-event-guests'
    )]
    public function toArray(): array
    {
        return [];
    }
}
