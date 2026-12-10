<?php

declare(strict_types=1);

namespace App\Twig;

use Twig\Attribute\AsTwigFilter;

final class UrlExtension
{
    /**
     * Only lets http(s) URLs through, so a stored "javascript:" or "data:" link
     * can never end up in an href attribute.
     */
    #[AsTwigFilter('safe_url')]
    public function safeUrl(?string $url): string
    {
        if ($url === null) {
            return '#';
        }

        $scheme = parse_url(trim($url), PHP_URL_SCHEME);

        return is_string($scheme) && in_array(strtolower($scheme), ['http', 'https'], true) ? trim($url) : '#';
    }
}
