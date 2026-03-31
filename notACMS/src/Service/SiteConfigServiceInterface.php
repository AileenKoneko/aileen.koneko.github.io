<?php

declare(strict_types=1);

namespace App\Service;

interface SiteConfigServiceInterface
{
    /**
     * @return string[] Ordered locale codes, first = default
     */
    public function getLocales(): array;

    public function getDefaultLocale(): string;

    /**
     * @return array<string, mixed> Config for a single locale (label, og_locale, date_format, etc.)
     */
    public function getLocaleConfig(string $locale): array;

    /**
     * @return array<string, mixed> Full site config from _site.yaml
     */
    public function getSiteConfig(): array;
}
