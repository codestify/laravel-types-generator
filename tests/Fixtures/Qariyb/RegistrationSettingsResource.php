<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class RegistrationSettingsResource
{
    #[GenerateTypes(
        name: 'RegistrationSettings',
        structure: [
            'registration_manually_enabled' => 'boolean',
            'registration_open' => 'boolean',
            'registration_closure_reason' => ['type' => 'string', 'nullable' => true],
            'registration_deadline' => ['type' => 'string', 'nullable' => true],
            'capacity_limit' => ['type' => 'number', 'nullable' => true],
            'group_registration_enabled' => 'boolean',
            'require_approval' => 'boolean',
            'confirmation_email_enabled' => 'boolean',
            'reminder_email_enabled' => 'boolean',
            'reminder_days_before' => 'number',
            'confirmation_custom_message' => ['type' => 'string', 'nullable' => true],
            'reminder_custom_message' => ['type' => 'string', 'nullable' => true],
            'approval_custom_message' => ['type' => 'string', 'nullable' => true],
            'custom_questions' => 'number',
            'terms_and_conditions' => ['type' => 'string', 'nullable' => true],
            'refund_policy' => 'string',
            'ticket_settings' => [
                'type' => 'object',
                'properties' => [
                    'allow_waitlist' => 'boolean',
                    'hide_ticket_quantity' => 'boolean',
                    'enable_promo_codes' => 'boolean',
                    'collect_attendee_info' => 'boolean',
                ],
            ],
            'form_fields' => [
                'type' => 'object',
                'properties' => [
                    'require_phone' => 'boolean',
                    'phone_field_type' => 'string',
                    'require_address' => 'boolean',
                    'require_company' => 'boolean',
                    'require_dietary_restrictions' => 'boolean',
                ],
            ],
        ],
        group: 'registration'
    )]
    public function toArray(): array
    {
        return [];
    }
}
