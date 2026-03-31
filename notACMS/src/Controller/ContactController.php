<?php

declare(strict_types=1);

namespace App\Controller;

use App\Attribute\LocalizedRoute;
use App\Form\ContactType;
use App\Service\Content\ContentServiceInterface;
use App\Service\Content\SidebarDataProviderInterface;
use App\Service\TurnstileValidatorInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Contracts\Translation\TranslatorInterface;

final class ContactController extends AbstractController
{
    public function __construct(
        private readonly ContentServiceInterface $contentService,
        private readonly SidebarDataProviderInterface $sidebar,
        private readonly TurnstileValidatorInterface $turnstile,
        private readonly MailerInterface $mailer,
        private readonly TranslatorInterface $translator,
        #[Autowire(service: 'monolog.logger.contact')]
        private readonly LoggerInterface $logger,
        #[Autowire('%env(CONTACT_EMAIL)%')]
        private readonly string $contactEmail,
        #[Autowire('%env(TURNSTILE_SITE_KEY)%')]
        private readonly string $turnstileSiteKey,
    ) {
    }

    #[LocalizedRoute('contact', path: '/contact/')]
    public function contact(string $locale): Response
    {
        $url = $this->generateUrl('contact_'.$locale);
        $page = $this->contentService->findByUrl($url, $locale);

        $form = $this->createForm(ContactType::class, null, ['locale' => $locale]);

        return $this->render('page/contact.html.twig', [
            'content' => $page,
            'form' => $form,
            'locale' => $locale,
            'sidebar' => $this->sidebar->getData($locale),
            'translation_map' => $this->contentService->getTranslationMap(),
            'turnstile_site_key' => $this->turnstileSiteKey,
        ]);
    }

    #[LocalizedRoute('api_contact', path: '/api/contact', methods: ['POST'])]
    public function submit(Request $request, string $locale): JsonResponse
    {
        $form = $this->createForm(ContactType::class, null, ['locale' => $locale]);
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            $errors = [];
            foreach (['name', 'email', 'website', 'subject', 'message'] as $field) {
                foreach ($form->get($field)->getErrors() as $error) {
                    $errors[$field] = $error->getMessage();

                    break;
                }
            }

            return new JsonResponse([
                'error' => $this->translator->trans('contact.form.error', locale: $locale),
                'errors' => $errors,
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $token = (string) $form->get('turnstile_token')->getData();
        if (!$this->turnstile->verify($token, $request->getClientIp())) {
            $this->logger->warning('Contact form CAPTCHA failed', [
                'ip' => $request->getClientIp(),
                'locale' => $locale,
            ]);

            return new JsonResponse([
                'error' => $this->translator->trans('contact.form.error', locale: $locale),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $data = $form->getData();

        try {
            $email = (new TemplatedEmail())
                ->from(new Address('holas@op.pl', 'holas.pl'))
                ->replyTo(new Address($data['email'], $data['name']))
                ->to($this->contactEmail)
                ->subject('[holas.pl] '.$data['subject'])
                ->htmlTemplate('email/contact.html.twig')
                ->context(['contact' => $data, 'locale' => $locale]);

            $this->mailer->send($email);

            $this->logger->info('Contact form email sent', [
                'from' => $data['email'],
                'subject' => $data['subject'],
                'locale' => $locale,
            ]);

            return new JsonResponse([
                'success' => true,
                'message' => $this->translator->trans('contact.form.success', locale: $locale),
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('Contact form email failed', ['exception' => $e]);

            return new JsonResponse([
                'error' => $this->translator->trans('contact.form.error', locale: $locale),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
