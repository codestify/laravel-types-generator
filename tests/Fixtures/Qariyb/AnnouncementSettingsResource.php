<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class AnnouncementSettingsResource
{
    #[GenerateTypes(
        name: 'AnnouncementSettings',
        structure: [
            'reply_to_email' => ['type' => 'string', 'nullable' => true],
            'sender_name' => ['type' => 'string', 'nullable' => true],
            'allow_unsubscribe' => 'boolean',
            'include_footer' => 'boolean',
        ],
        group: 'events'
    )]
    public function toArray(): array
    {
        return [];
    }
}
