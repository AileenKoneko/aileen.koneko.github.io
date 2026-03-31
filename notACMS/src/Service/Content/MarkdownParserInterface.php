<?php

declare(strict_types=1);

namespace App\Service\Content;

use App\Content\ValueObject\ParsedMarkdown;

interface MarkdownParserInterface
{
    public function parse(string $markdown): ParsedMarkdown;
}
