<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class DiscountCodeResource
{
    #[GenerateTypes(
        name: 'DiscountCode',
        structure: [
            'id' => 'string',
            'code' => 'string',
            'description' => ['type' => 'string', 'nullable' => true],
            'discount_type' => 'number',
            'discount_type_label' => 'string',
            'discount_value' => 'number',
            'formatted_discount_value' => 'string',
            'valid_from' => ['type' => 'string', 'nullable' => true],
            'valid_until' => ['type' => 'string', 'nullable' => true],
            'valid_from_date' => ['type' => 'string', 'nullable' => true],
            'valid_until_date' => ['type' => 'string', 'nullable' => true],
            'updated_at' => 'string',
            'max_uses' => ['type' => 'number', 'nullable' => true],
            'current_uses' => 'number',
            'is_active' => 'boolean',
            'created_at' => 'string',
        ],
        group: 'registration'
    )]
    public function toArray(): array
    {
        return [];
    }
}
