<?php

declare(strict_types=1);

namespace App\Service\Content;

use App\Content\ValueObject\SidebarData;

final class SidebarDataProvider implements SidebarDataProviderInterface
{
    public function __construct(
        private readonly ContentServiceInterface $contentService,
    ) {
    }

    public function getData(string $locale): SidebarData
    {
        $tree = $this->contentService->getTree($locale);

        return new SidebarData(
            recentPosts: $this->contentService->getRecentPosts($locale, 5),
            categories: $tree->getAllCategories(),
            tags: $tree->getAllTags(),
            archiveMonths: $tree->getArchiveMonths(),
        );
    }
}
