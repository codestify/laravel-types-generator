<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Foreign;

use Thinktomorrow\TypescriptTransformer\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'OrganizationType',
    structure: [
        'id' => 'string',
        'name' => 'string',
        'slug' => 'string',
        'description' => 'string|null',
        'is_active' => 'boolean',
    ]
)]
class ForeignAttributeResource {}
