<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Pag;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'PagList',
    structure: [
        'tags' => 'Paginated<'.PagTagResource::class.'>',
        'more' => 'Paginated<PagTag>|null',
    ]
)]
class PagListResource {}
