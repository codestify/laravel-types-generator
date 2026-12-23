<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Pag;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(name: 'PagTag', structure: ['label' => 'string'])]
class PagTagResource {}
