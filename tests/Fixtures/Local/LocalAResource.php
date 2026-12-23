<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Local;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(name: 'LocalA', structure: ['s' => 'Shared'], types: ['Shared' => ['a' => 'string']])]
class LocalAResource {}
