<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Quote;

enum QuoteEnum: string
{
    case Possessive = "it's";
    case Plain = 'plain';
}
