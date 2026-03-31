<?php

declare(strict_types=1);

namespace App\Controller;

use App\Attribute\LocalizedRoute;
use App\Content\Enum\CardLayout;
use App\Service\Content\ContentServiceInterface;
use App\Service\Content\SidebarDataProviderInterface;
use App\Service\SiteConfigServiceInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

final class HomeController extends AbstractController
{
    public function __construct(
        private readonly ContentServiceInterface $contentService,
        private readonly SidebarDataProviderInterface $sidebar,
        private readonly SiteConfigServiceInterface $siteConfig,
    ) {
    }

    #[LocalizedRoute('home', path: '/')]
    public function home(string $locale): Response
    {
        $tree = $this->contentService->getTree($locale);
        $prefix = $locale === $this->siteConfig->getDefaultLocale() ? '/' : '/'.$locale.'/';
        $page = $tree->findByUrl($prefix);

        return $this->render('page/home.html.twig', [
            'content' => $page,
            'recentPosts' => $this->contentService->getRecentPosts($locale, 5),
            'sidebar' => $this->sidebar->getData($locale),
            'locale' => $locale,
            'translation_map' => $this->contentService->getTranslationMap(),
            'card_layouts' => CardLayout::cycle(),
        ]);
    }
}
