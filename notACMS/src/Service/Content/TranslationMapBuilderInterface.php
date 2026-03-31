<?php

declare(strict_types=1);

namespace App\Service\Content;

use App\Content\ContentTree;

interface TranslationMapBuilderInterface
{
    /**
     * @param array<string, ContentTree> $trees
     *
     * @return array<string, array<string, string>>
     */
    public function build(array $trees): array;
}
