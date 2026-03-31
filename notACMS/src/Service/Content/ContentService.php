<?php

declare(strict_types=1);

namespace App\Service\Content;

use App\Content\ContentItem;
use App\Content\ContentTree;
use App\Service\Preview\DraftPreviewServiceInterface;
use App\Service\Preview\ScheduledPreviewServiceInterface;
use App\Service\SiteConfigServiceInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Yaml\Yaml;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

final class ContentService implements ContentServiceInterface
{
    /** @var array<string, ContentTree> */
    private array $trees = [];

    /** @var array<string, array<string, string>>|null */
    private ?array $translationMap = null;

    /** @var array<string, array<string, string>>|null */
    private ?array $tagTranslations = null;

    public function __construct(
        private readonly ContentTreeBuilderInterface $builder,
        private readonly CacheInterface $cache,
        private readonly TranslationMapBuilderInterface $translationMapBuilder,
        private readonly DraftPreviewServiceInterface $draftPreviewService,
        private readonly ScheduledPreviewServiceInterface $scheduledPreviewService,
        private readonly SiteConfigServiceInterface $siteConfig,
        #[Autowire('%kernel.environment%')]
        private readonly string $env,
        #[Autowire('%kernel.project_dir%/content')]
        private readonly string $contentDir,
    ) {
    }

    public function getTree(string $locale): ContentTree
    {
        if (isset($this->trees[$locale])) {
            return $this->trees[$locale];
        }

        if ('dev' === $this->env) {
            // No cache in dev — rebuild every request
            $this->trees[$locale] = $this->builder->build($locale);
            $this->trees[$locale]->setIncludeDrafts($this->draftPreviewService->isEnabled());
            $this->trees[$locale]->setIncludeScheduled($this->scheduledPreviewService->isEnabled());
        } else {
            $this->trees[$locale] = $this->cache->get(
                'content_tree_'.$locale,
                function (ItemInterface $item) use ($locale): ContentTree {
                    $item->expiresAfter(null); // cached indefinitely, invalidated by build command

                    return $this->builder->build($locale);
                },
            );
        }

        return $this->trees[$locale];
    }

    public function findByUrl(string $url, string $locale): ?ContentItem
    {
        return $this->getTree($locale)->findByUrl($url);
    }

    public function findPostBySlug(string $slug, string $locale): ?ContentItem
    {
        return $this->getTree($locale)->findPostBySlug($slug);
    }

    public function findScheduledPostBySlug(string $slug, string $locale): ?ContentItem
    {
        return $this->getTree($locale)->findScheduledPostBySlug($slug);
    }

    /**
     * @return ContentItem[]
     */
    public function getPosts(string $locale, int $page = 1, int $perPage = 10): array
    {
        $all = $this->getTree($locale)->getAllPosts();

        return array_slice($all, ($page - 1) * $perPage, $perPage);
    }

    public function getTotalPosts(string $locale): int
    {
        return count($this->getTree($locale)->getAllPosts());
    }

    /**
     * @return ContentItem[]
     */
    public function getRecentPosts(string $locale, int $limit = 5): array
    {
        return array_slice($this->getTree($locale)->getAllPosts(), 0, $limit);
    }

    /**
     * @return array<string, array<string, string>>
     */
    public function getTranslationMap(): array
    {
        if (null === $this->translationMap) {
            $trees = [];
            foreach ($this->siteConfig->getLocales() as $locale) {
                $trees[$locale] = $this->getTree($locale);
            }
            $this->translationMap = $this->translationMapBuilder->build($trees);
        }

        return $this->translationMap;
    }

    public function translateTag(string $tag, string $fromLocale, string $toLocale): string
    {
        if ($fromLocale === $toLocale) {
            return $tag;
        }

        $map = $this->loadTagTranslations();
        $defaultLocale = $this->siteConfig->getDefaultLocale();

        if ($fromLocale === $defaultLocale) {
            return $map[$tag][$toLocale] ?? $tag;
        }

        foreach ($map as $canonical => $translations) {
            if (($translations[$fromLocale] ?? null) === $tag) {
                if ($toLocale === $defaultLocale) {
                    return $canonical;
                }

                return $translations[$toLocale] ?? $tag;
            }
        }

        return $tag;
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function loadTagTranslations(): array
    {
        if (null !== $this->tagTranslations) {
            return $this->tagTranslations;
        }

        $path = $this->contentDir.'/_tags.yaml';
        if (!file_exists($path)) {
            return $this->tagTranslations = [];
        }

        $data = Yaml::parseFile($path);

        return $this->tagTranslations = is_array($data) ? $data : [];
    }

    public function invalidateCache(string $locale): void
    {
        $this->cache->delete('content_tree_'.$locale);
        unset($this->trees[$locale]);
        $this->translationMap = null;
    }
}
