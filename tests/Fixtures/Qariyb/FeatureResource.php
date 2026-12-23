<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'Feature',
    structure: [
        'id' => 'string',
        'name' => 'string',
        'slug' => 'string',
        'description' => 'string|null',
        'icon' => 'string|null',
        'requires_value' => 'boolean',
        'value_type' => 'string',
        'value_options' => 'string[]|null',
        'category' => ['type' => 'FeatureCategorySummary', 'optional' => true],
        'pivot' => ['type' => 'FeaturePivot', 'optional' => true],
    ],
    types: [
        'FeatureCategorySummary' => [
            'id' => 'string',
            'name' => 'string',
            'slug' => 'string',
            'icon' => 'string|null',
        ],
        'FeaturePivot' => [
            'value' => 'string|boolean|number|null',
        ],
    ]
)]
class FeatureResource {}
