<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'EventSeoData',
    structure: [
        'meta_title' => ['type' => 'string', 'nullable' => true],
        'meta_description' => ['type' => 'string', 'nullable' => true],
        'meta_keywords' => ['type' => 'string[]'],
        'canonical_url' => ['type' => 'string', 'nullable' => true],
        'tracking_code' => ['type' => 'string', 'nullable' => true],
    ],
    group: 'events'
)]
class SeoResource {}
