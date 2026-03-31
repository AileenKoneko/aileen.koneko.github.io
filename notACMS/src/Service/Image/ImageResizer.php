<?php

declare(strict_types=1);

namespace App\Service\Image;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

final class ImageResizer implements ImageResizerInterface
{
    public function __construct(
        #[Autowire('%app.image_quality%')]
        private readonly int $defaultQuality,
        #[Autowire('%app.image_magick_flags%')]
        private readonly string $magickFlags,
    ) {
    }

    public function optimize(string $path, ?int $quality = null): void
    {
        $quality ??= $this->defaultQuality;
        $output = [];
        $returnCode = 0;
        exec(
            'magick '
            .escapeshellarg($path)
            .' -quality '.escapeshellarg((string) $quality)
            .' '.$this->magickFlags
            .' '.escapeshellarg($path),
            $output,
            $returnCode,
        );

        if (0 !== $returnCode) {
            throw new \RuntimeException(sprintf('ImageMagick optimize failed for %s (exit %d): %s', $path, $returnCode, implode("\n", $output)));
        }
    }

    public function resize(string $sourcePath, string $targetPath, int $width, ?int $quality = null): void
    {
        $quality ??= $this->defaultQuality;
        (new Filesystem())->mkdir(dirname($targetPath));

        $output = [];
        $returnCode = 0;
        exec(
            'magick '
            .escapeshellarg($sourcePath)
            .' -resize '.escapeshellarg($width.'x')
            .' -quality '.escapeshellarg((string) $quality)
            .' '.$this->magickFlags
            .' '.escapeshellarg($targetPath),
            $output,
            $returnCode,
        );

        if (0 !== $returnCode) {
            throw new \RuntimeException(sprintf('ImageMagick resize failed for %s (exit %d): %s', $sourcePath, $returnCode, implode("\n", $output)));
        }
    }
}
