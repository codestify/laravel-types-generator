<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Grammar;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(name: 'GrammarTag', structure: ['label' => 'string'])]
class GrammarTagResource {}
