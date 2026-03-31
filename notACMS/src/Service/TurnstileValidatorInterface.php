<?php

declare(strict_types=1);

namespace App\Service;

interface TurnstileValidatorInterface
{
    public function verify(string $token, ?string $remoteIp = null): bool;
}
