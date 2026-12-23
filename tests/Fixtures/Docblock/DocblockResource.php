<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Docblock;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

/**
 * The docblock mentions the class keyword before the declaration.
 */
#[GenerateTypes(
    name: 'Docblock',
    structure: ['id' => 'string']
)]
class DocblockResource {}
