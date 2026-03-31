<?php

declare(strict_types=1);

namespace App\Twig;

use App\Service\Content\ContentServiceInterface;
use App\Service\SiteConfigServiceInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;
use Twig\TwigFunction;

final class SiteConfigExtension extends AbstractExtension implements GlobalsInterface
{
    /**
     * @param int[] $imageVariantWidths
     */
    public function __construct(
        private readonly SiteConfigServiceInterface $siteConfig,
        private readonly ContentServiceInterface $contentService,
        #[Autowire('%app.image_variant_widths%')]
        private readonly array $imageVariantWidths,
    ) {
    }

    public function getGlobals(): array
    {
        $site = $this->siteConfig->getSiteConfig();

        return [
            'site_name' => $site['name'] ?? '',
            'site_base_url' => $site['base_url'] ?? '',
            'site_description' => $site['description'] ?? '',
            'site_social' => $site['social'] ?? [],
            'site_author' => $site['author'] ?? [],
            'site_locales' => $site['locales'] ?? [],
            'site_default_locale' => $this->siteConfig->getDefaultLocale(),
            'site_locales_list' => $this->siteConfig->getLocales(),
            'image_variant_widths' => $this->imageVariantWidths,
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('content_url', $this->contentUrl(...)),
        ];
    }

    public function contentUrl(string $directoryKey, string $locale): string
    {
        $tree = $this->contentService->getTree($locale);
        $item = $tree->findByDirectoryKey($directoryKey);

        return $item?->url() ?? '/';
    }
}
