<?php

declare(strict_types=1);

namespace LaravelPolyglot\Services;

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;

final class ContextScanner
{
    public function __construct(
        private readonly Filesystem $files,
        private readonly string $basePath,
    ) {
    }

    /**
     * @param string[]|null $limitPaths
     *
     * @return array<int, array{file: string, snippet: string}>
     */
    public function findUsages(string $group, string $key, ?array $limitPaths = null): array
    {
        $patterns = [
            sprintf("__('%s.%s')", $group, $key),
            sprintf("__(\"%s.%s\")", $group, $key),
        ];

        $viewsPath = $this->basePath . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'views';

        $extra = (array) config('polyglot.extra_view_paths', []);

        $candidatePaths = [];

        if ($limitPaths !== null && $limitPaths !== []) {
            $candidatePaths = $limitPaths;
        } else {
            $candidatePaths[] = $viewsPath;

            foreach ($extra as $relative) {
                if (! is_string($relative) || $relative === '') {
                    continue;
                }

                $candidatePaths[] = $this->basePath . DIRECTORY_SEPARATOR . ltrim($relative, DIRECTORY_SEPARATOR);
            }
        }

        $paths = [];

        foreach ($candidatePaths as $path) {
            if (! is_string($path) || $path === '') {
                continue;
            }

            if (! $this->files->isDirectory($path)) {
                continue;
            }

            $paths[] = $path;
        }

        if ($paths === []) {
            return [];
        }

        $finder = new Finder();
        $finder->files()->in($paths)->name('*.blade.php');

        $results = [];

        foreach ($finder as $file) {
            $contents = $file->getContents();

            foreach ($patterns as $pattern) {
                $offset = 0;

                while (($position = strpos($contents, $pattern, $offset)) !== false) {
                    $snippet = $this->extractSnippet($contents, $position, \strlen($pattern));

                    $results[] = [
                        'file' => $file->getRealPath() ?: $file->getPathname(),
                        'snippet' => $snippet,
                    ];

                    $offset = $position + \strlen($pattern);
                }
            }
        }

        return $results;
    }

    private function extractSnippet(string $contents, int $position, int $length): string
    {
        $start = max(0, $position - 120);
        $end = min(\strlen($contents), $position + $length + 120);

        $snippet = substr($contents, $start, $end - $start);

        $snippet = preg_replace('/\s+/', ' ', $snippet ?? '') ?? '';

        return trim($snippet);
    }
}
