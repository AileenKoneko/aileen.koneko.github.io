<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\Preview\DraftPreviewServiceInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class DraftPreviewController extends AbstractController
{
    public function __construct(
        private readonly DraftPreviewServiceInterface $draftPreviewService,
        #[Autowire('%kernel.environment%')]
        private readonly string $env,
    ) {
    }

    #[Route('/dev/drafts/toggle', name: 'dev_drafts_toggle', methods: ['GET'])]
    public function toggle(Request $request): RedirectResponse
    {
        if ('dev' !== $this->env) {
            throw $this->createNotFoundException();
        }

        $this->draftPreviewService->toggle();

        $referer = $request->headers->get('referer', '/');

        return $this->redirect($referer);
    }
}
