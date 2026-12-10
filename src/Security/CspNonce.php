<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Contracts\Service\ResetInterface;
use Twig\Attribute\AsTwigFunction;

/**
 * Holds the Content-Security-Policy nonce of the current request.
 */
final class CspNonce implements ResetInterface
{
    private ?string $nonce = null;

    #[AsTwigFunction('csp_nonce')]
    public function get(): string
    {
        return $this->nonce ??= rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
    }

    public function isUsed(): bool
    {
        return $this->nonce !== null;
    }

    public function reset(): void
    {
        $this->nonce = null;
    }
}
