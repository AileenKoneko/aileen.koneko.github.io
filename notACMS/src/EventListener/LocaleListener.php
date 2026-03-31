<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Service\SiteConfigServiceInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Translation\LocaleAwareInterface;

// Run after Symfony's LocaleListener (16) and LocaleAwareListener (15),
// so we win and the translator picks up the correct locale.
#[AsEventListener(event: KernelEvents::REQUEST, priority: 8)]
final class LocaleListener
{
    public function __construct(
        private readonly LocaleAwareInterface $translator,
        private readonly SiteConfigServiceInterface $siteConfig,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $path = $request->getPathInfo();

        $locale = $this->detectLocale($path);

        $request->setLocale($locale);
        $this->translator->setLocale($locale);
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
}
