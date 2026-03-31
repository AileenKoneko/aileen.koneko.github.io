<?php

declare(strict_types=1);

namespace App\Command;

use App\Content\ValueObject\RenderResult;
use App\Service\Content\ContentServiceInterface;
use App\Service\Image\ImageResizerInterface;
use App\Service\Image\ResponsiveImageServiceInterface;
use App\Service\SiteConfigServiceInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsCommand(name: 'app:build', description: 'Build static HTML site')]
final class BuildStaticSiteCommand extends Command
{
    /**
     * @param int[] $variantWidths
     */
    public function __construct(
        private readonly HttpKernelInterface $kernel,
        private readonly ContentServiceInterface $contentService,
        private readonly ImageResizerInterface $imageResizer,
        private readonly ResponsiveImageServiceInterface $responsiveImageService,
        private readonly SiteConfigServiceInterface $siteConfig,
        private readonly UrlGeneratorInterface $router,
        #[Autowire('%kernel.project_dir%')] private readonly string $projectDir,
        #[Autowire('%app.posts_per_page%')] private readonly int $postsPerPage,
        #[Autowire('%app.image_variant_widths%')] private readonly array $variantWidths,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'output-dir',
            'o',
            InputOption::VALUE_OPTIONAL,
            'Output directory',
            'public/static',
        );
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $io = new SymfonyStyle($input, $output);
        $io->title('Building static site');

        $outputDir = $this->projectDir.'/'.$input->getOption('output-dir');
        $fs = new Filesystem();

        $io->section('Clearing output directory');
        if (is_dir($outputDir)) {
            $fs->remove($outputDir);
        }
        $fs->mkdir($outputDir);

        foreach ($this->siteConfig->getLocales() as $locale) {
            $this->contentService->invalidateCache($locale);
        }

        $result = $this->renderPages($outputDir, $fs, $io, $output);

        $this->copyMediaFiles($outputDir, $fs, $io);
        $optimized = $this->optimizeOriginals($outputDir, $io);
        $variants = $this->generateResponsiveImages($outputDir, $io);

        $io->newLine();
        $io->success(
            sprintf(
                'Generated %d pages (%d skipped), optimized %d images, generated %d responsive variants',
                $result->pages,
                $result->skipped,
                $optimized,
                $variants,
            ),
        );

        if ([] !== $result->errors) {
            $io->warning('Errors encountered:');
            foreach ($result->errors as $err) {
                $io->text("  - $err");
            }
        }

        $io->text(sprintf('Output: %s', $outputDir));
        $io->text(
            'Next step: npx pagefind --site public/static --output-path public/pagefind',
        );

        return Command::SUCCESS;
    }

    /**
     * @return string[]
     */
    private function collectRoutes(): array
    {
        $routes = [];
        $defaultLocale = $this->siteConfig->getDefaultLocale();

        foreach ($this->siteConfig->getLocales() as $locale) {
            $tree = $this->contentService->getTree($locale);

            $routes[] = $this->route('home_'.$locale);
            $routes[] = $this->route('blog_list_'.$locale);

            $posts = $tree->getAllPosts();
            $totalPages = (int) ceil(count($posts) / $this->postsPerPage);
            for ($page = 2; $page <= $totalPages; ++$page) {
                $routes[] = $this->route('blog_list_paginated_'.$locale, ['page' => $page]);
            }

            foreach ($posts as $post) {
                $routes[] = $post->url();
            }

            foreach ($tree->getScheduledPosts() as $post) {
                $routes[] = $post->url();
            }

            foreach ($tree->getAllCategories() as $cat) {
                $routes[] = $this->route('blog_category_'.$locale, ['category' => $cat->slug]);
            }

            foreach ($tree->getAllTags() as $tag) {
                $routes[] = $this->route('blog_tag_'.$locale, ['tag' => $tag->slug]);
            }

            foreach ($tree->getArchiveMonths() as $archive) {
                $routes[] = $this->route('blog_archive_'.$locale, [
                    'year' => $archive->year,
                    'month' => sprintf('%02d', $archive->month),
                ]);
            }

            foreach (array_keys($tree->getArchiveYears()) as $year) {
                $routes[] = $this->route('blog_archive_year_'.$locale, ['year' => $year]);
            }

            $homeUrl = $this->route('home_'.$locale);
            foreach ($tree->getStaticPages() as $page) {
                if (
                    !$page->isDynamic()
                    && '' !== $page->url()
                    && $page->url() !== $homeUrl
                ) {
                    $routes[] = $page->url();
                }
            }

            $routes[] = $this->route('search_'.$locale);
        }

        return array_unique($routes);
    }

    private function renderPages(
        string $outputDir,
        Filesystem $fs,
        SymfonyStyle $io,
        OutputInterface $output,
    ): RenderResult {
        $routes = $this->collectRoutes();
        $io->section('Rendering pages');
        $io->text(sprintf('Collected %d URLs to render', count($routes)));

        $pages = 0;
        $skipped = 0;
        $errors = [];

        foreach ($routes as $url) {
            try {
                $html = $this->renderUrl($url);
                $this->writeHtml($outputDir, $url, $html, $fs);
                ++$pages;
                if ($output->isVerbose()) {
                    $io->text("  ✓ $url");
                }
            } catch (\Throwable $e) {
                $errors[] = "$url: ".$e->getMessage();
                ++$skipped;
                if ($output->isVerbose()) {
                    $io->text("  ✗ $url: ".$e->getMessage());
                }
            }
        }

        $feedUrls = [$this->route('sitemap')];
        foreach ($this->siteConfig->getLocales() as $locale) {
            $feedUrls[] = $this->route('rss_'.$locale);
        }
        foreach ($feedUrls as $url) {
            try {
                $content = $this->renderUrl($url);
                $path = $outputDir.$url;
                if (str_ends_with($url, '/')) {
                    $fs->dumpFile(rtrim($path, '/').'/index.xml', $content);
                } else {
                    $fs->dumpFile($path, $content);
                }
                ++$pages;
            } catch (\Throwable $e) {
                $errors[] = "$url: ".$e->getMessage();
            }
        }

        $defaultLocale = $this->siteConfig->getDefaultLocale();
        $errorPages = [];
        foreach ($this->siteConfig->getLocales() as $locale) {
            $prefix = $locale === $defaultLocale ? '' : $locale.'/';
            $errorPages[$this->route('error_404_'.$locale)] = $prefix.'404.html';
            $errorPages[$this->route('error_500_'.$locale)] = $prefix.'500.html';
        }
        foreach ($errorPages as $url => $filename) {
            $request = Request::create($url, 'GET');
            $request->attributes->set('_static_build', true);
            $response = $this->kernel->handle(
                $request,
                HttpKernelInterface::SUB_REQUEST,
                false,
            );
            $fs->dumpFile(
                $outputDir.'/'.$filename,
                (string) $response->getContent(),
            );
            ++$pages;
            if ($output->isVerbose()) {
                $io->text("  ✓ error page → $filename");
            }
        }

        return new RenderResult($pages, $skipped, $errors);
    }

    private function optimizeOriginals(string $outputDir, SymfonyStyle $io): int
    {
        $mediaDir = $outputDir.'/media';
        if (!is_dir($mediaDir)) {
            return 0;
        }

        $finder = new Finder()->files()->in($mediaDir)->name('*.webp');
        $optimized = 0;

        foreach ($finder as $file) {
            $baseName = $file->getFilenameWithoutExtension();

            if ($this->isVariantFile($baseName)) {
                continue;
            }

            $this->imageResizer->optimize($file->getRealPath());
            ++$optimized;
            if ($io->isVerbose()) {
                $io->text(
                    '  optimized: '.
                        basename($file->getPath()).
                        '/'.
                        $file->getFilename(),
                );
            }
        }

        if (0 < $optimized) {
            $io->text(sprintf('Optimized %d original image(s)', $optimized));
        }

        return $optimized;
    }

    private function generateResponsiveImages(
        string $outputDir,
        SymfonyStyle $io,
    ): int {
        $mediaDir = $outputDir.'/media';
        if (!is_dir($mediaDir)) {
            return 0;
        }

        $finder = new Finder()->files()->in($mediaDir)->name('*.webp');
        $generated = 0;

        foreach ($finder as $file) {
            $baseName = $file->getFilenameWithoutExtension();

            if ($this->isVariantFile($baseName)) {
                continue;
            }

            $filePath = $file->getRealPath();
            $imageInfo = @getimagesize($filePath);

            if (false === $imageInfo) {
                continue;
            }

            $width = $imageInfo[0];
            $dir = $file->getPath();

            $variantWidths = $this->responsiveImageService->getVariantWidths($width);

            foreach ($variantWidths as $variantWidth) {
                $this->imageResizer->resize($filePath, $dir.'/'.$baseName.'-'.$variantWidth.'w.webp', $variantWidth);
                ++$generated;

                if ($io->isVerbose()) {
                    $io->text('  variant: '.basename($dir).'/'.$baseName.'-'.$variantWidth.'w.webp');
                }
            }
        }

        if (0 < $generated) {
            $io->text(
                sprintf('Generated %d responsive image variant(s)', $generated),
            );
        }

        return $generated;
    }

    private function copyMediaFiles(
        string $outputDir,
        Filesystem $fs,
        SymfonyStyle $io,
    ): void {
        $contentDir = $this->projectDir.'/content';
        $finder = new Finder()->directories()->in($contentDir)->name('files');

        $copied = 0;
        foreach ($finder as $dir) {
            $postDirName = basename($dir->getPath());
            $targetDir = $outputDir.'/media/'.$postDirName;
            $fs->mirror($dir->getRealPath(), $targetDir);
            ++$copied;
            if ($io->isVerbose()) {
                $io->text("  media: $postDirName/");
            }
        }

        if (0 < $copied) {
            $io->text(
                sprintf('Copied media from %d content directories', $copied),
            );
        }
    }

    private function renderUrl(string $url): string
    {
        $request = Request::create($url, 'GET');
        $request->attributes->set('_static_build', true);

        $response = $this->kernel->handle(
            $request,
            HttpKernelInterface::SUB_REQUEST,
            false,
        );

        if (Response::HTTP_BAD_REQUEST <= $response->getStatusCode()) {
            throw new \RuntimeException(sprintf('HTTP %d for %s', $response->getStatusCode(), $url));
        }

        return $response->getContent();
    }

    private function writeHtml(
        string $outputDir,
        string $url,
        string $html,
        Filesystem $fs,
    ): void {
        // '/' → /index.html, '/foo/' → /foo/index.html
        $path = '/' === $url ? '' : rtrim($url, '/');
        $filePath = $outputDir.$path.'/index.html';
        $fs->dumpFile($filePath, $html);
    }

    /**
     * @param array<string, mixed> $params
     */
    private function route(string $name, array $params = []): string
    {
        return $this->router->generate($name, $params);
    }

    private function isVariantFile(string $baseName): bool
    {
        foreach ($this->variantWidths as $w) {
            if (str_ends_with($baseName, '-'.$w.'w')) {
                return true;
            }
        }

        return false;
    }
}
