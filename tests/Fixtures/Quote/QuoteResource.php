<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Quote;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(name: 'Quote', structure: ['q' => QuoteEnum::class, 'n' => QuoteLevel::class])]
class QuoteResource {}
