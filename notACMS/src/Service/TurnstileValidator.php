<?php

declare(strict_types=1);

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class TurnstileValidator implements TurnstileValidatorInterface
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        #[Autowire('%env(TURNSTILE_SECRET_KEY)%')]
        private readonly string $secretKey,
        #[Autowire(service: 'monolog.logger.contact')]
        private readonly LoggerInterface $logger,
    ) {
    }

    public function verify(string $token, ?string $remoteIp = null): bool
    {
        if ('' === $token) {
            $this->logger->warning('Turnstile token is empty');

            return false;
        }

        try {
            $body = [
                'secret' => $this->secretKey,
                'response' => $token,
            ];
            if (null !== $remoteIp) {
                $body['remoteip'] = $remoteIp;
            }

            $response = $this->httpClient->request('POST', self::VERIFY_URL, [
                'body' => $body,
            ]);

            $data = $response->toArray();

            return (bool) ($data['success'] ?? false);
        } catch (\Throwable $e) {
            $this->logger->error('Turnstile verification failed', [
                'exception' => $e,
                'token_length' => strlen($token),
            ]);

            return false;
        }
    }
}
