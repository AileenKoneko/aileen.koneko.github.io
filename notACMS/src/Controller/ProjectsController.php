<?php

declare(strict_types=1);

namespace App\Controller;

use App\Attribute\LocalizedRoute;
use App\Content\ContentItem;
use App\Service\Content\ContentServiceInterface;
use App\Service\Content\SidebarDataProviderInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

final class ProjectsController extends AbstractController
{
    public function __construct(
        private readonly ContentServiceInterface $contentService,
        private readonly SidebarDataProviderInterface $sidebar,
    ) {
    }

    #[LocalizedRoute('projects', path: '/projects/')]
    public function projects(string $locale): Response
    {
        $tree = $this->contentService->getTree($locale);
        $url = $this->generateUrl('projects_'.$locale);
        $page = $tree->findByUrl($url);

        if (null === $page) {
            throw $this->createNotFoundException('Projects page not found');
        }

        $category = $page->slug();
        $allProjects = $tree->getPostsByCategory($category);
        $featuredProjects = array_values(array_filter($allProjects, fn (ContentItem $p): bool => $p->isFeatured()));

        return $this->render('page/projects.html.twig', [
            'content' => $page,
            'featured_projects' => $featuredProjects,
            'total_projects' => count($allProjects),
            'sidebar' => $this->sidebar->getData($locale),
            'locale' => $locale,
            'translation_map' => $this->contentService->getTranslationMap(),
        ]);
    }
}
