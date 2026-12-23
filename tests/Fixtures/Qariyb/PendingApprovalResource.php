<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class PendingApprovalResource
{
    #[GenerateTypes(
        name: 'PendingApproval',
        structure: [
            'id' => 'string',
            'order_number' => 'string',
            'attendee' => 'PendingAttendeeInfo',
            'ticket_count' => 'number',
            'total_amount' => 'number',
            'total_amount_formatted' => 'string',
            'submitted_at' => 'string',
            'submitted_at_relative' => 'string',
            'custom_answers' => ['type' => 'object', 'nullable' => true],
            'approval_status' => 'string',
        ],
        types: [
            'PendingAttendeeInfo' => [
                'name' => 'string',
                'email' => 'string',
                'phone' => ['type' => 'string', 'nullable' => true],
            ],
        ],
        group: 'manage-event-approvals'
    )]
    public function toArray(): array
    {
        return [];
    }
}
