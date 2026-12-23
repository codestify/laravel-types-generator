<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Grammar;

enum GrammarStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
}
