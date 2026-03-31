<?php

declare(strict_types=1);

namespace App\Content\ValueObject;

final readonly class ParsedMarkdown
{
    /**
     * @param array<string, mixed> $frontMatter
     */
    public function __construct(
        public array $frontMatter,
        public string $html,
    ) {
    }
}
