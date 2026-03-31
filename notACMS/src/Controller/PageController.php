<?php

declare(strict_types=1);

namespace App\Controller;

use App\Attribute\LocalizedRoute;
use App\Service\Content\ContentServiceInterface;
use App\Service\Content\SidebarDataProviderInterface;
use App\Service\SiteConfigServiceInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PageController extends AbstractController
{
    public function __construct(
        private readonly ContentServiceInterface $contentService,
        private readonly SidebarDataProviderInterface $sidebar,
        private readonly SiteConfigServiceInterface $siteConfig,
    ) {
    }

    #[Route('/sitemap.xml', name: 'sitemap')]
    public function sitemap(): Response
    {
        $itemsByLocale = [];
        foreach ($this->siteConfig->getLocales() as $locale) {
            $tree = $this->contentService->getTree($locale);
            $itemsByLocale[$locale] = array_merge($tree->getAllPosts(), $tree->getAllPages());
        }

        $response = $this->render('feed/sitemap.xml.twig', [
            'items_by_locale' => $itemsByLocale,
            'translation_map' => $this->contentService->getTranslationMap(),
        ]);
        $response->headers->set('Content-Type', 'application/xml; charset=UTF-8');

        return $response;
    }

    #[LocalizedRoute('static_page', path: '/{slug}/', requirements: ['slug' => '[a-z0-9-]+'], priority: -50)]
    public function staticPage(string $locale, string $slug): Response
    {
        $prefix = $locale === $this->siteConfig->getDefaultLocale() ? '/' : '/'.$locale.'/';
        $url = $prefix.$slug.'/';

        $page = $this->contentService->findByUrl($url, $locale);
        if (null === $page) {
            throw $this->createNotFoundException("Page not found: $url");
        }

        $template = $page->template();
        if (1 !== preg_match('/^[a-z]+\/[a-z-]+$/', $template)) {
            throw $this->createNotFoundException("Invalid template: $template");
        }

        return $this->render($template.'.html.twig', [
            'content' => $page,
            'sidebar' => $this->sidebar->getData($locale),
            'locale' => $locale,
            'translation_map' => $this->contentService->getTranslationMap(),
        ]);
    }
}
