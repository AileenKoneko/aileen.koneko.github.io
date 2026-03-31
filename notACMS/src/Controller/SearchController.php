<?php

declare(strict_types=1);

namespace App\Controller;

use App\Attribute\LocalizedRoute;
use App\Service\Content\ContentServiceInterface;
use App\Service\Content\SidebarDataProviderInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

final class SearchController extends AbstractController
{
    public function __construct(
        private readonly ContentServiceInterface $contentService,
        private readonly SidebarDataProviderInterface $sidebar,
    ) {
    }

    #[LocalizedRoute('search', path: '/search/')]
    public function search(string $locale): Response
    {
        return $this->render('search/index.html.twig', [
            'locale' => $locale,
            'sidebar' => $this->sidebar->getData($locale),
            'translation_map' => $this->contentService->getTranslationMap(),
        ]);
    }
}
