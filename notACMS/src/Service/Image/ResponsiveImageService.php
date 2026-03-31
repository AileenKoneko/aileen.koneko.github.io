<?php

declare(strict_types=1);

namespace App\Service\Image;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class ResponsiveImageService implements ResponsiveImageServiceInterface
{
    /** @var int[] */
    private readonly array $variantWidths;

    /**
     * @param int[] $variantWidths
     */
    public function __construct(
        #[Autowire('%app.image_variant_widths%')]
        array $variantWidths,
    ) {
        $sorted = $variantWidths;
        sort($sorted);
        $this->variantWidths = $sorted;
    }

    public function getVariantWidths(int $sourceWidth): array
    {
        return array_values(array_filter(
            $this->variantWidths,
            fn (int $w) => $w < $sourceWidth,
        ));
    }

    public function buildSrcset(string $src, int $sourceWidth): string
    {
        $widths = $this->getVariantWidths($sourceWidth);
        if ([] === $widths) {
            return '';
        }

        $base = substr($src, 0, -5);
        $parts = [];
        foreach ($widths as $w) {
            $parts[] = sprintf('%s-%dw.webp %dw', $base, $w, $w);
        }
        $parts[] = sprintf('%s %dw', $src, $sourceWidth);

        return implode(', ', $parts);
    }
}
