<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'FeatureCategory',
    structure: [
        'id' => 'string',
        'name' => 'string',
        'slug' => 'string',
        'description' => 'string|null',
        'icon' => 'string|null',
        'features' => 'Feature[]',
    ]
)]
class FeatureCategoryResource {}
