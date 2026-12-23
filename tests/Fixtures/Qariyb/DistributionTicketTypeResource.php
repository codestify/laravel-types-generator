<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class DistributionTicketTypeResource
{
    #[GenerateTypes(
        name: 'DistributionTicketType',
        structure: [
            'name' => 'string',
            'price' => 'number',
            'currency' => 'string',
        ],
        group: 'orders'
    )]
    public function toArray(): array
    {
        return [];
    }
}
