<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'EventParticipant',
    structure: [
        'id' => 'string',
        'name' => 'string',
        'image' => ['type' => 'string', 'nullable' => true],
        'title' => 'string',
        'bio' => 'string',
        'organization' => ['type' => 'string', 'nullable' => true],
    ],
    group: 'events'
)]
class SpeakerResource {}
