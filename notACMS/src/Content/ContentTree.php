<?php

declare(strict_types=1);

namespace App\Content;

use App\Content\ValueObject\AdjacentPosts;
use App\Content\ValueObject\ArchiveMonth;
use App\Content\ValueObject\CategoryCount;
use App\Content\ValueObject\TagCount;

final class ContentTree implements \Countable
{
    /** @var ContentItem[] */
    private array $posts = [];

    /** @var ContentItem[] */
    private array $pages = [];

    /** @var array<string, ContentItem> */
    private array $urlMap = [];

    /** @var ContentItem[]|null */
    private ?array $sortedPosts = null;

    private bool $includeDrafts = false;

    private bool $includeScheduled = false;

    public function addPost(ContentItem $item): void
    {
        $this->posts[] = $item;
        $this->sortedPosts = null;
        if ($item->url()) {
            $this->urlMap[$item->url()] = $item;
        }
    }

    public function addPage(ContentItem $item): void
    {
        $this->pages[] = $item;
        if ($item->url()) {
            $this->urlMap[$item->url()] = $item;
        }
    }

    public function findByUrl(string $url): ?ContentItem
    {
        return $this->urlMap[$url] ?? null;
    }

    public function findByDirectoryKey(string $directoryKey): ?ContentItem
    {
        foreach ($this->pages as $page) {
            if ($page->directoryKey() === $directoryKey) {
                return $page;
            }
        }

        foreach ($this->posts as $post) {
            if ($post->directoryKey() === $directoryKey) {
                return $post;
            }
        }

        return null;
    }

    public function setIncludeDrafts(bool $includeDrafts): void
    {
        if ($this->includeDrafts !== $includeDrafts) {
            $this->includeDrafts = $includeDrafts;
            $this->sortedPosts = null;
        }
    }

    public function setIncludeScheduled(bool $includeScheduled): void
    {
        if ($this->includeScheduled !== $includeScheduled) {
            $this->includeScheduled = $includeScheduled;
            $this->sortedPosts = null;
        }
    }

    /** @return ContentItem[] */
    public function getAllPosts(): array
    {
        if (null === $this->sortedPosts) {
            $posts = array_values(array_filter(
                $this->posts,
                fn (ContentItem $p) => ($this->includeDrafts || !$p->isDraft()) && ($this->includeScheduled || !$p->isScheduled()),
            ));
            usort($posts, function (ContentItem $a, ContentItem $b): int {
                if ($a->isPinned() !== $b->isPinned()) {
                    return $a->isPinned() ? -1 : 1;
                }

                return $b->date() <=> $a->date();
            });
            $this->sortedPosts = $posts;
        }

        return $this->sortedPosts;
    }

    /** @return ContentItem[] */
    public function getPostsByCategory(string $category): array
    {
        return array_values(array_filter(
            $this->getAllPosts(),
            fn (ContentItem $p) => $p->category() === $category,
        ));
    }

    /** @return ContentItem[] */
    public function getPostsByTag(string $tag): array
    {
        return array_values(array_filter(
            $this->getAllPosts(),
            fn (ContentItem $p) => in_array($tag, $p->tags(), true),
        ));
    }

    /** @return ContentItem[] */
    public function getPostsByYearMonth(int $year, int $month): array
    {
        return array_values(array_filter(
            $this->getAllPosts(),
            function (ContentItem $p) use ($year, $month): bool {
                $d = $p->date();

                return null !== $d && (int) $d->format('Y') === $year && (int) $d->format('m') === $month;
            },
        ));
    }

    public function findPostBySlug(string $slug): ?ContentItem
    {
        return $this->findBySlug($slug, $this->getAllPosts());
    }

    /** @return ContentItem[] */
    public function getScheduledPosts(): array
    {
        return array_values(array_filter(
            $this->posts,
            fn (ContentItem $p) => !$p->isDraft() && $p->isScheduled(),
        ));
    }

    public function findScheduledPostBySlug(string $slug): ?ContentItem
    {
        return $this->findBySlug($slug, $this->getScheduledPosts());
    }

    /**
     * @param ContentItem[] $posts
     */
    private function findBySlug(string $slug, array $posts): ?ContentItem
    {
        foreach ($posts as $post) {
            if ($post->slug() === $slug) {
                return $post;
            }
        }

        return null;
    }

    /** @return TagCount[] */
    public function getAllTags(): array
    {
        $tags = [];
        foreach ($this->getAllPosts() as $post) {
            foreach ($post->tags() as $tag) {
                $tags[$tag] = ($tags[$tag] ?? 0) + 1;
            }
        }
        uksort($tags, static fn (string $a, string $b) => [$tags[$b], $a] <=> [$tags[$a], $b]);

        return array_map(
            fn (string $tag, int $count) => new TagCount($tag, $count),
            array_keys($tags),
            array_values($tags),
        );
    }

    /** @return CategoryCount[] */
    public function getAllCategories(): array
    {
        $categories = [];
        foreach ($this->getAllPosts() as $post) {
            $cat = $post->category();
            if ($cat) {
                $categories[$cat] = ($categories[$cat] ?? 0) + 1;
            }
        }

        return array_map(
            fn (string $cat, int $count) => new CategoryCount($cat, $count),
            array_keys($categories),
            array_values($categories),
        );
    }

    /** @return ArchiveMonth[] */
    public function getArchiveMonths(): array
    {
        $months = [];
        foreach ($this->getAllPosts() as $post) {
            $d = $post->date();
            if (null === $d) {
                continue;
            }
            $key = $d->format('Y-m');
            $months[$key] = ($months[$key] ?? 0) + 1;
        }

        krsort($months);

        return array_map(function (string $key, int $count): ArchiveMonth {
            [$year, $month] = explode('-', $key);

            return new ArchiveMonth((int) $year, (int) $month, $count);
        }, array_keys($months), array_values($months));
    }

    /** @return ContentItem[] */
    public function getPostsByYear(int $year): array
    {
        return array_values(array_filter(
            $this->getAllPosts(),
            static fn (ContentItem $p): bool => null !== $p->date() && (int) $p->date()->format('Y') === $year,
        ));
    }

    /** @return array<int, int> year => count, newest first */
    public function getArchiveYears(): array
    {
        $years = [];
        foreach ($this->getAllPosts() as $post) {
            $d = $post->date();
            if (null === $d) {
                continue;
            }
            $year = (int) $d->format('Y');
            $years[$year] = ($years[$year] ?? 0) + 1;
        }
        krsort($years);

        return $years;
    }

    /** @return ContentItem[] */
    public function getAllPages(): array
    {
        $pages = $this->pages;
        usort($pages, fn (ContentItem $a, ContentItem $b) => $a->menuWeight() <=> $b->menuWeight());

        return $pages;
    }

    /** @return ContentItem[] */
    public function getNavigationItems(): array
    {
        return array_values(array_filter(
            $this->getAllPages(),
            fn (ContentItem $p) => $p->hasMenu(),
        ));
    }

    /** @return ContentItem[] */
    public function getStaticPages(): array
    {
        return array_values(array_filter(
            $this->pages,
            fn (ContentItem $p) => !$p->isDynamic(),
        ));
    }

    /** @return ContentItem[] */
    public function getSeriesPosts(string $seriesKey): array
    {
        $posts = array_filter(
            $this->getAllPosts(),
            static fn (ContentItem $p): bool => $p->series() === $seriesKey,
        );

        usort($posts, static fn (ContentItem $a, ContentItem $b): int => ($a->seriesOrder() ?? 0) <=> ($b->seriesOrder() ?? 0));

        return $posts;
    }

    /** @return ContentItem[] */
    public function getAllItems(): array
    {
        return array_merge($this->posts, $this->pages);
    }

    /** @return array<string, ContentItem> */
    public function getUrlMap(): array
    {
        return $this->urlMap;
    }

    public function count(): int
    {
        return count($this->getAllPosts());
    }

    /** @return ContentItem[] */
    public function getRelatedPosts(ContentItem $current, int $limit = 3): array
    {
        $posts = $this->getAllPosts();

        $related = [];

        foreach ($current->relatedSlugs() as $slug) {
            foreach ($posts as $post) {
                if ($post->slug() === $slug) {
                    $related[] = $post;

                    break;
                }
            }
        }

        $related = array_slice($related, 0, $limit);

        if (count($related) >= $limit) {
            return $related;
        }

        $scores = [];

        foreach ($posts as $i => $post) {
            if ($post->url() === $current->url()) {
                continue;
            }

            if (in_array($post, $related, true)) {
                continue;
            }

            $score = 0;

            if ($post->category() === $current->category()) {
                $score += 2;
            }

            $score += count(array_intersect($post->tags(), $current->tags()));

            if (0 < $score) {
                $scores[$i] = $score;
            }
        }

        arsort($scores);

        $remaining = $limit - count($related);

        foreach (array_keys(array_slice($scores, 0, $remaining, true)) as $i) {
            $related[] = $posts[$i];
        }

        if (count($related) < $limit) {
            foreach ($posts as $post) {
                if (count($related) >= $limit) {
                    break;
                }

                if ($post->url() === $current->url()) {
                    continue;
                }

                if (in_array($post, $related, true)) {
                    continue;
                }

                $related[] = $post;
            }
        }

        return $related;
    }

    public function getAdjacentPosts(ContentItem $current): AdjacentPosts
    {
        $posts = array_values($this->getAllPosts());
        $currentIndex = null;

        foreach ($posts as $k => $post) {
            if ($post->url() === $current->url()) {
                $currentIndex = $k;

                break;
            }
        }

        if (null === $currentIndex) {
            return new AdjacentPosts(prev: null, next: null);
        }

        return new AdjacentPosts(
            prev: $currentIndex < count($posts) - 1 ? $posts[$currentIndex + 1] : null,
            next: 0 < $currentIndex ? $posts[$currentIndex - 1] : null,
        );
    }
}
