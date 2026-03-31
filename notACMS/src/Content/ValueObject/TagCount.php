<?php

declare(strict_types=1);

namespace App\Content\ValueObject;

final readonly class TagCount
{
    public function __construct(
        public string $slug,
        public int $count,
    ) {
    }
}
