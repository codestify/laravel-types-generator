<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class EventCustomQuestionResource
{
    #[GenerateTypes(
        name: 'EventCustomQuestion',
        structure: [
            'id' => 'string',
            'question' => 'string',
            'type' => "'text' | 'select' | 'checkbox' | 'radio'",
            'required' => 'boolean',
            'options' => 'string[]',
            'display_order' => 'number',
        ],
        group: 'events'
    )]
    public function toArray(): array
    {
        return [];
    }
}
