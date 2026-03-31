<?php

declare(strict_types=1);

namespace App\Service\Preview;

use Symfony\Component\HttpFoundation\RequestStack;

final class ScheduledPreviewService implements ScheduledPreviewServiceInterface
{
    public function __construct(private readonly RequestStack $requestStack)
    {
    }

    public function isEnabled(): bool
    {
        $request = $this->requestStack->getCurrentRequest();
        if (null === $request || !$request->hasSession()) {
            return false;
        }

        return (bool) $request->getSession()->get(self::SESSION_KEY, true);
    }

    public function toggle(): void
    {
        $request = $this->requestStack->getCurrentRequest();
        if (null === $request || !$request->hasSession()) {
            return;
        }

        $request->getSession()->set(self::SESSION_KEY, !$this->isEnabled());
    }
}
