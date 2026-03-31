<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Yaml\Yaml;

final class SiteConfigService implements SiteConfigServiceInterface
{
    /** @var array<string, mixed>|null */
    private ?array $config = null;

    /** @var string[]|null */
    private ?array $locales = null;

    public function __construct(
        #[Autowire('%kernel.project_dir%/content')]
        private readonly string $contentDir,
    ) {
    }

    public function getLocales(): array
    {
        if (null === $this->locales) {
            $config = $this->load();
            $this->locales = array_keys($config['locales'] ?? []);
        }

        return $this->locales;
    }

    public function getDefaultLocale(): string
    {
        $locales = $this->getLocales();

        return $locales[0] ?? 'en';
    }

    public function getLocaleConfig(string $locale): array
    {
        $config = $this->load();

        return $config['locales'][$locale] ?? [];
    }

    public function getSiteConfig(): array
    {
        return $this->load();
    }

    /**
     * @return array<string, mixed>
     */
    private function load(): array
    {
        if (null === $this->config) {
            $raw = Yaml::parseFile($this->contentDir.'/_site.yaml');
            $this->config = $raw['site'] ?? [];
        }

        return $this->config;
    }
}
