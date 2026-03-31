<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\Image\ImageResizerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Finder\Finder;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/media/{dirKey}/{filename}', name: 'media_file', requirements: ['dirKey' => '[a-z0-9_-]+', 'filename' => '[^/]+'])]
final class MediaController
{
    /** @var array<string, int> suffix → target width */
    private readonly array $variantWidthMap;

    /**
     * @param int[] $variantWidths
     */
    public function __construct(
        #[Autowire('%kernel.project_dir%/content')]
        private readonly string $contentDir,
        #[Autowire('%kernel.cache_dir%')]
        private readonly string $cacheDir,
        private readonly ImageResizerInterface $imageResizer,
        #[Autowire('%app.image_variant_widths%')]
        array $variantWidths,
    ) {
        $map = [];
        foreach ($variantWidths as $w) {
            $map['-'.$w.'w'] = $w;
        }
        $this->variantWidthMap = $map;
    }

    public function __invoke(string $dirKey, string $filename): Response
    {
        [$originalFilename, $variantWidth] = $this->parseVariant($filename);

        $originalPath = $this->findSourceFile($dirKey, $originalFilename);

        if (null !== $variantWidth) {
            return $this->serveVariant($originalPath, $dirKey, $filename, $variantWidth);
        }

        return new BinaryFileResponse($originalPath);
    }

    /**
     * @return array{string, int|null}
     */
    private function parseVariant(string $filename): array
    {
        $baseName = pathinfo($filename, \PATHINFO_FILENAME);

        foreach ($this->variantWidthMap as $suffix => $width) {
            if (str_ends_with($baseName, $suffix)) {
                $originalBase = substr($baseName, 0, -\strlen($suffix));

                return [$originalBase.'.webp', $width];
            }
        }

        return [$filename, null];
    }

    private function findSourceFile(string $dirKey, string $filename): string
    {
        $finder = (new Finder())
            ->directories()
            ->in($this->contentDir)
            ->name($dirKey);

        foreach ($finder as $dir) {
            $filePath = $dir->getRealPath().'/files/'.$filename;

            if (!is_file($filePath)) {
                continue;
            }

            $realPath = realpath($filePath);
            $allowedBase = realpath($this->contentDir);

            if (false === $realPath || false === $allowedBase || !str_starts_with($realPath, $allowedBase.\DIRECTORY_SEPARATOR)) {
                throw new NotFoundHttpException();
            }

            return $realPath;
        }

        throw new NotFoundHttpException(sprintf('Media file not found: %s/%s', $dirKey, $filename));
    }

    private function serveVariant(string $originalPath, string $dirKey, string $variantFilename, int $width): Response
    {
        $variantPath = $this->cacheDir.'/media-variants/'.$dirKey.'/'.$variantFilename;

        if (!is_file($variantPath)) {
            $this->imageResizer->resize($originalPath, $variantPath, $width);
        }

        if (!is_file($variantPath)) {
            return new BinaryFileResponse($originalPath);
        }

        return new BinaryFileResponse($variantPath);
    }
}
