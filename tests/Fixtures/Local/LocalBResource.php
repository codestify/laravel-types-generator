<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Local;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(name: 'LocalB', structure: ['s' => 'Shared'], types: ['Shared' => ['b' => 'number']])]
class LocalBResource {}
