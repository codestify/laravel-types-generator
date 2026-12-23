<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class MoneyResource
{
    #[GenerateTypes(
        name: 'Money',
        structure: [
            'amount' => 'number',
            'currency' => 'string',
            'formatted' => 'string',
        ],
        group: 'common'
    )]
    public function toArray(): array
    {
        return [];
    }
}
