<?php

declare(strict_types=1);

namespace App\Twig;

use Twig\Attribute\AsTwigFilter;

final class CarImageExtension
{
    /**
     * Convert car name to image filename
     * Example: "Custom Pickup" -> "custompickup"
     */
    #[AsTwigFilter('car_image')]
    public function carImage(string $carName): string
    {
        // Remove all non-alphabetic characters and convert to lowercase
        return strtolower((string) preg_replace('/[^a-zA-Z]/', '', $carName));
    }
}
