<?php

declare(strict_types=1);

namespace App\Service\Content;

use App\Content\ContentItem;
use App\Content\ContentTree;
use App\Service\SiteConfigServiceInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Finder\Finder;

final class ContentTreeBuilder implements ContentTreeBuilderInterface
{
    public function __construct(
        private readonly MarkdownParserInterface $parser,
        private readonly SiteConfigServiceInterface $siteConfig,
        #[Autowire('%kernel.project_dir%/content')]
        private readonly string $contentDir,
    ) {
    }

    public function build(string $locale): ContentTree
    {
        $tree = new ContentTree();

        if (!is_dir($this->contentDir)) {
            return $tree;
        }

        $finder = (new Finder())
            ->files()
            ->in($this->contentDir)
            ->name($locale.'.md')
            ->name('_index_'.$locale.'.md')
            ->sortByName();

        foreach ($finder as $file) {
            $relativePath = $file->getRelativePathname();
            $content = $file->getContents();

            $parsed = $this->parser->parse($content);

            $isIndex = str_starts_with(basename($relativePath), '_index_');
            $directoryKey = basename(dirname($relativePath));

            $url = $this->computeUrl($parsed->frontMatter, $locale);

            $item = new ContentItem(
                frontMatter: $parsed->frontMatter,
                htmlContent: $parsed->html,
                locale: $locale,
                url: $url,
                sourcePath: $relativePath,
                isIndexItem: $isIndex,
                directoryKey: $directoryKey,
            );

            if ($isIndex) {
                $tree->addPage($item);
            } elseif (str_starts_with($relativePath, 'blog/')) {
                $tree->addPost($item);
            } else {
                $tree->addPage($item);
            }
        }

        return $tree;
    }

    /**
     * @param array<string, mixed> $fm
     */
    private function computeUrl(array $fm, string $locale): string
    {
        $slug = $fm['slug'] ?? '';

        if ($locale !== $this->siteConfig->getDefaultLocale()) {
            $slug = '' === $slug ? $locale : $locale.'/'.$slug;
        }

        if ('' === $slug) {
            return '/';
        }

        return '/'.ltrim($slug, '/').'/';
    }
}
