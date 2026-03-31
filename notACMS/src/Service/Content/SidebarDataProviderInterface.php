<?php

declare(strict_types=1);

namespace App\Service\Content;

use App\Content\ValueObject\SidebarData;

interface SidebarDataProviderInterface
{
    public function getData(string $locale): SidebarData;
}
