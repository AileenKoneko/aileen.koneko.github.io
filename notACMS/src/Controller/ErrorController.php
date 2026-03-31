<?php

declare(strict_types=1);

namespace App\Controller;

use App\Attribute\LocalizedRoute;
use App\Service\Content\ContentServiceInterface;
use App\Service\Content\SidebarDataProviderInterface;
use App\Service\SiteConfigServiceInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ErrorHandler\Exception\FlattenException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ErrorController extends AbstractController
{
    public function __construct(
        private readonly ContentServiceInterface $contentService,
        private readonly SidebarDataProviderInterface $sidebar,
        private readonly SiteConfigServiceInterface $siteConfig,
    ) {
    }

    #[LocalizedRoute('error_404', path: '/404/')]
    public function notFound(Request $request, string $locale): Response
    {
        return $this->renderErrorPage($locale, 404);
    }

    #[LocalizedRoute('error_500', path: '/500/')]
    public function serverError(Request $request, string $locale): Response
    {
        return $this->renderErrorPage($locale, 500);
    }

    public function __invoke(Request $request, FlattenException $exception): Response
    {
        $locale = $this->detectLocale($request->getPathInfo());

        return $this->renderErrorPage($locale, $exception->getStatusCode());
    }

    private function detectLocale(string $path): string
    {
        $defaultLocale = $this->siteConfig->getDefaultLocale();

        foreach ($this->siteConfig->getLocales() as $locale) {
            if ($locale === $defaultLocale) {
                continue;
            }

            if (str_starts_with($path, '/'.$locale.'/') || '/'.$locale === $path) {
                return $locale;
            }
        }

        return $defaultLocale;
    }

    private function renderErrorPage(string $locale, int $statusCode): Response
    {
        try {
            $sidebar = $this->sidebar->getData($locale);
            $translationMap = $this->contentService->getTranslationMap();
        } catch (\Throwable) {
            $sidebar = null;
            $translationMap = [];
        }

        return $this->render('page/error.html.twig', [
            'status_code' => $statusCode,
            'status_text' => Response::$statusTexts[$statusCode] ?? 'Error',
            'locale' => $locale,
            'sidebar' => $sidebar,
            'translation_map' => $translationMap,
            'content' => null,
        ], new Response('', $statusCode));
    }
}
