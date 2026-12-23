<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Match;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(name: 'MatchTypo', structure: ['item' => 'Itme'])]
class MatchTypoResource {}
