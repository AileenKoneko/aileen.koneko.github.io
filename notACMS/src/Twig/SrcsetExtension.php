<?php

declare(strict_types=1);

namespace App\Twig;

use App\Service\Image\ResponsiveImageServiceInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class SrcsetExtension extends AbstractExtension
{
    /** @var array<string, int|null> */
    private array $widthCache = [];

    public function __construct(
        #[Autowire('%kernel.project_dir%/content')]
        private readonly string $contentDir,
        private readonly ResponsiveImageServiceInterface $responsiveImageService,
    ) {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('srcset_media', $this->srcsetMedia(...)),
        ];
    }

    public function srcsetMedia(string $html): string
    {
        $result = preg_replace_callback(
            '/<img(\s[^>]*)src="(\/media\/[^"]+\.webp)"([^>]*)>/i',
            function (array $matches): string {
                $before = $matches[1];
                $src = $matches[2];
                $after = $matches[3];

                if (str_contains($before, 'srcset') || str_contains($after, 'srcset')) {
                    return $matches[0];
                }

                $width = $this->getSourceWidth($src);

                if (null === $width) {
                    return $matches[0];
                }

                $srcset = $this->responsiveImageService->buildSrcset($src, $width);

                if ('' === $srcset) {
                    return $matches[0];
                }

                return sprintf(
                    '<img%ssrc="%s" srcset="%s" sizes="(max-width: 48em) 100vw, 720px"%s>',
                    $before,
                    $src,
                    $srcset,
                    $after,
                );
            },
            $html,
        );

        return $result ?? $html;
    }

    private function getSourceWidth(string $mediaSrc): ?int
    {
        if (array_key_exists($mediaSrc, $this->widthCache)) {
            return $this->widthCache[$mediaSrc];
        }

        $path = $this->findSourceFile($mediaSrc);

        if (null === $path) {
            return $this->widthCache[$mediaSrc] = null;
        }

        $info = @getimagesize($path);

        return $this->widthCache[$mediaSrc] = false !== $info ? $info[0] : null;
    }

    private function findSourceFile(string $mediaSrc): ?string
    {
        $parts = explode('/', ltrim($mediaSrc, '/'));

        if (3 > count($parts) || 'media' !== $parts[0]) {
            return null;
        }

        $postDir = $parts[1];
        $filename = implode('/', array_slice($parts, 2));

        foreach ([
            $this->contentDir.'/blog/*/'.$postDir.'/files/'.$filename,
            $this->contentDir.'/pages/'.$postDir.'/files/'.$filename,
        ] as $pattern) {
            $matches = glob($pattern);

            if (!empty($matches) && file_exists($matches[0])) {
                return $matches[0];
            }
        }

        return null;
    }
}
