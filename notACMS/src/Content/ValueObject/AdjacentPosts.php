<?php

declare(strict_types=1);

namespace App\Content\ValueObject;

use App\Content\ContentItem;

final readonly class AdjacentPosts
{
    public function __construct(
        public ?ContentItem $prev,
        public ?ContentItem $next,
    ) {
    }
}
