<?php

declare(strict_types=1);

namespace App\Content\ValueObject;

final readonly class CategoryCount
{
    public function __construct(
        public string $slug,
        public int $count,
    ) {
    }
}
