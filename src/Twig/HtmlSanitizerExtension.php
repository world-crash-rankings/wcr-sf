<?php

declare(strict_types=1);

namespace App\Twig;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Twig\Attribute\AsTwigFilter;

final readonly class HtmlSanitizerExtension
{
    public function __construct(
        private HtmlSanitizerInterface $richTextSanitizer,
    ) {
    }

    #[AsTwigFilter('sanitize_html', isSafe: ['html'])]
    public function sanitizeHtml(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        return $this->richTextSanitizer->sanitize($html);
    }
}
