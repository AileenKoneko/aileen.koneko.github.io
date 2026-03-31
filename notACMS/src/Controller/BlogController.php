<?php

declare(strict_types=1);

namespace App\Controller;

use App\Attribute\LocalizedRoute;
use App\Content\ContentItem;
use App\Content\Enum\CardLayout;
use App\Service\Content\ContentServiceInterface;
use App\Service\Content\SidebarDataProviderInterface;
use App\Service\SiteConfigServiceInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;

final class BlogController extends AbstractController
{
    public function __construct(
        private readonly ContentServiceInterface $contentService,
        private readonly SidebarDataProviderInterface $sidebar,
        private readonly SiteConfigServiceInterface $siteConfig,
        #[Autowire('%app.posts_per_page%')]
        private readonly int $postsPerPage,
        #[Autowire('%app.rss_limit%')]
        private readonly int $rssLimit,
    ) {
    }

    #[LocalizedRoute('blog_list', path: '/blog/')]
    #[LocalizedRoute('blog_list_paginated', path: '/blog/page/{page}/', requirements: ['page' => '\d+'])]
    public function list(string $locale, int $page = 1): Response
    {
        $total = $this->contentService->getTotalPosts($locale);
        $totalPages = (int) ceil($total / $this->postsPerPage);
        $page = max(1, min($page, max(1, $totalPages)));

        $ctx = $this->buildContext($locale);
        $ctx['posts'] = $this->contentService->getPosts($locale, $page, $this->postsPerPage);
        $ctx['current_page'] = $page;
        $ctx['total_pages'] = $totalPages;
        $ctx['total_posts'] = $total;
        $ctx['filter_type'] = null;
        $ctx['filter_value'] = null;
        $ctx['index_content'] = $this->getIndexContent($locale);

        return $this->render('blog/list.html.twig', $ctx);
    }

    #[LocalizedRoute('blog_category', path: '/blog/{category}/', requirements: ['category' => '[a-z0-9-]+'])]
    public function category(string $locale, string $category): Response
    {
        $post = $this->contentService->findPostBySlug($category, $locale);
        if (null !== $post) {
            return $this->renderPost($locale, $post);
        }

        $scheduled = $this->contentService->findScheduledPostBySlug($category, $locale);
        if (null !== $scheduled) {
            return $this->renderComingSoon($locale, $scheduled);
        }

        return $this->renderCategory($locale, $category);
    }

    #[LocalizedRoute('blog_tag', path: '/tag/{tag}/', requirements: ['tag' => '[a-z0-9-]+'])]
    public function tag(string $locale, string $tag): Response
    {
        $posts = $this->contentService->getTree($locale)->getPostsByTag($tag);
        if (empty($posts)) {
            throw $this->createNotFoundException("Tag not found: $tag");
        }

        $locales = $this->siteConfig->getLocales();
        $otherLocales = array_values(array_filter($locales, fn (string $l): bool => $l !== $locale));
        $otherLocale = $otherLocales[0] ?? $locale;

        $otherTag = $this->contentService->translateTag($tag, $locale, $otherLocale);
        $otherTagPosts = $this->contentService->getTree($otherLocale)->getPostsByTag($otherTag);
        $langSwitchUrl = !empty($otherTagPosts)
            ? $this->generateUrl('blog_tag_'.$otherLocale, ['tag' => $otherTag])
            : $this->generateUrl('blog_list_'.$otherLocale);

        $ctx = $this->buildContext($locale);
        $ctx['posts'] = $posts;
        $ctx['filter_type'] = 'tag';
        $ctx['filter_value'] = $tag;
        $ctx['current_page'] = 1;
        $ctx['total_pages'] = 1;
        $ctx['index_content'] = null;
        $ctx['lang_switch_url'] = $langSwitchUrl;

        return $this->render('blog/list.html.twig', $ctx);
    }

    #[LocalizedRoute('blog_archive', path: '/archive/{year}/{month}/', requirements: ['year' => '\d{4}', 'month' => '\d{2}'])]
    public function archive(string $locale, int $year, int $month): Response
    {
        $posts = $this->contentService->getTree($locale)->getPostsByYearMonth($year, $month);

        $ctx = $this->buildContext($locale);
        $ctx['posts'] = $posts;
        $ctx['filter_type'] = 'archive';
        $ctx['archive_year'] = $year;
        $ctx['archive_month'] = $month;
        $ctx['current_page'] = 1;
        $ctx['total_pages'] = 1;
        $ctx['index_content'] = null;

        return $this->render('blog/list.html.twig', $ctx);
    }

    #[LocalizedRoute('blog_archive_year', path: '/archive/{year}/', requirements: ['year' => '\d{4}'])]
    public function archiveYear(string $locale, int $year): Response
    {
        $posts = $this->contentService->getTree($locale)->getPostsByYear($year);

        $ctx = $this->buildContext($locale);
        $ctx['posts'] = $posts;
        $ctx['filter_type'] = 'archive';
        $ctx['archive_year'] = $year;
        $ctx['current_page'] = 1;
        $ctx['total_pages'] = 1;
        $ctx['index_content'] = null;

        return $this->render('blog/list.html.twig', $ctx);
    }

    #[LocalizedRoute('rss', path: '/feed/')]
    public function feed(string $locale): Response
    {
        $posts = $this->contentService->getRecentPosts($locale, $this->rssLimit);

        $response = $this->render('feed/rss.xml.twig', [
            'posts' => $posts,
            'locale' => $locale,
        ]);
        $response->headers->set('Content-Type', 'application/rss+xml; charset=UTF-8');

        return $response;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildContext(string $locale): array
    {
        return [
            'locale' => $locale,
            'sidebar' => $this->sidebar->getData($locale),
            'translation_map' => $this->contentService->getTranslationMap(),
            'card_layouts' => CardLayout::cycle(),
        ];
    }

    private function renderCategory(string $locale, string $category): Response
    {
        $posts = $this->contentService->getTree($locale)->getPostsByCategory($category);
        if (empty($posts)) {
            throw $this->createNotFoundException("Category not found: $category");
        }

        $ctx = $this->buildContext($locale);
        $ctx['posts'] = $posts;
        $ctx['filter_type'] = 'category';
        $ctx['filter_value'] = $category;
        $ctx['current_page'] = 1;
        $ctx['total_pages'] = 1;
        $ctx['index_content'] = $this->getIndexContent($locale, $category);

        return $this->render('blog/list.html.twig', $ctx);
    }

    private function renderPost(string $locale, ContentItem $post): Response
    {
        $ctx = $this->buildContext($locale);
        $ctx['content'] = $post;
        $tree = $this->contentService->getTree($locale);
        $ctx['related_posts'] = $tree->getRelatedPosts($post, 3);
        $adjacent = $tree->getAdjacentPosts($post);
        $ctx['prev_post'] = $adjacent->prev;
        $ctx['next_post'] = $adjacent->next;

        $seriesPosts = [];
        $seriesCurrentPart = 1;
        if (null !== $post->series()) {
            $seriesPosts = $tree->getSeriesPosts($post->series());
            foreach ($seriesPosts as $i => $seriesPost) {
                if ($seriesPost->url() === $post->url()) {
                    $seriesCurrentPart = $i + 1;

                    break;
                }
            }
        }
        $ctx['series_posts'] = $seriesPosts;
        $ctx['series_current_part'] = $seriesCurrentPart;

        return $this->render('blog/post.html.twig', $ctx);
    }

    private function renderComingSoon(string $locale, ContentItem $post): Response
    {
        $ctx = $this->buildContext($locale);
        $ctx['post'] = $post;

        return $this->render('page/coming-soon.html.twig', $ctx);
    }

    private function getIndexContent(string $locale, ?string $categorySlug = null): ?ContentItem
    {
        $listUrl = $this->generateUrl('blog_list_'.$locale);
        $url = null === $categorySlug ? $listUrl : $listUrl.$categorySlug.'/';

        return $this->contentService->getTree($locale)->findByUrl($url);
    }
}
