<?php

declare(strict_types=1);

namespace App\Service\Content;

use App\Content\ContentTree;

interface ContentTreeBuilderInterface
{
    public function build(string $locale): ContentTree;
}
