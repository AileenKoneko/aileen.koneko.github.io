<?php

declare(strict_types=1);

namespace App\Controller;

use App\Attribute\LocalizedRoute;
use App\Service\Content\ContentServiceInterface;
use App\Service\Content\SidebarDataProviderInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

final class PapersController extends AbstractController
{
    public function __construct(
        private readonly ContentServiceInterface $contentService,
        private readonly SidebarDataProviderInterface $sidebar,
    ) {
    }

    #[LocalizedRoute('papers', path: '/papers/')]
    public function papers(string $locale): Response
    {
        $tree = $this->contentService->getTree($locale);
        $url = $this->generateUrl('papers_'.$locale);
        $page = $tree->findByUrl($url);

        if (null === $page) {
            throw $this->createNotFoundException('Papers page not found');
        }

        return $this->render('page/papers.html.twig', [
            'content' => $page,
            'sidebar' => $this->sidebar->getData($locale),
            'locale' => $locale,
            'translation_map' => $this->contentService->getTranslationMap(),
        ]);
    }
}
