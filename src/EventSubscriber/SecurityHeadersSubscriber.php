<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Security\CspNonce;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/**
 * Adds the HTTP security headers (CSP, anti-framing, HSTS...) to every main response.
 */
final readonly class SecurityHeadersSubscriber
{
    public function __construct(
        private CspNonce $cspNonce,
        #[Autowire('%env(default::UMAMI_URL)%')]
        private ?string $umamiUrl = null,
    ) {
    }

    #[AsEventListener]
    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $headers = $event->getResponse()->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        if (!$headers->has('Content-Security-Policy')) {
            $headers->set('Content-Security-Policy', $this->buildCsp(str_starts_with($request->getPathInfo(), '/admin/logs')));
        }
    }

    private function buildCsp(bool $logViewer): string
    {
        $scriptSrc = ["'self'"];
        $connectSrc = ["'self'"];
        $styleSrc = ["'self'", "'unsafe-inline'"];
        $fontSrc = ["'self'", 'data:'];

        // fdekker/log-viewer-bundle loads Bootstrap and its icons from jsDelivr (with SRI).
        if ($logViewer) {
            $styleSrc[] = 'https://cdn.jsdelivr.net';
            $fontSrc[] = 'https://cdn.jsdelivr.net';
        }

        $umamiOrigin = $this->umamiOrigin();
        if ($umamiOrigin !== null) {
            $scriptSrc[] = $umamiOrigin;
            $connectSrc[] = $umamiOrigin;
        }

        // The nonce is only generated when a template asked for it (inline importmap scripts).
        if ($this->cspNonce->isUsed()) {
            $scriptSrc[] = sprintf("'nonce-%s'", $this->cspNonce->get());
        }

        return implode('; ', [
            "default-src 'self'",
            'script-src ' . implode(' ', $scriptSrc),
            // Bootstrap, Quill and Turbo set inline styles.
            'style-src ' . implode(' ', $styleSrc),
            // News content may embed external or pasted (data:) images.
            "img-src 'self' data: https:",
            'font-src ' . implode(' ', $fontSrc),
            'connect-src ' . implode(' ', $connectSrc),
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }

    private function umamiOrigin(): ?string
    {
        if ($this->umamiUrl === null || $this->umamiUrl === '') {
            return null;
        }

        $parts = parse_url($this->umamiUrl);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host']) || !in_array($parts['scheme'], ['http', 'https'], true)) {
            return null;
        }

        return $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }
}
