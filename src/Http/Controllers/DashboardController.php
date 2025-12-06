<?php

declare(strict_types=1);

namespace LaravelPolyglot\Http\Controllers;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Filesystem\Filesystem;

final class DashboardController
{
    public function __construct(
        private readonly Filesystem $files,
        private readonly ViewFactory $viewFactory,
    ) {
    }

    public function __invoke(): View
    {
        $langPath = app()->langPath();
        $locales = $this->discoverLocales($this->files, $langPath);

        $fallbackLocale = (string) config('app.fallback_locale');
        $fallbackDir = rtrim($langPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $fallbackLocale;

        $groups = $this->discoverGroups($this->files, $fallbackDir);

        $data = [];

        foreach ($locales as $locale) {
            $localeDir = rtrim($langPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $locale;

            $totalFallback = 0;
            $totalTarget = 0;
            $totalPending = 0;
            $groupStats = [];
            $pendingItems = [];

            foreach ($groups as $group) {
                $fallbackFile = $fallbackDir . DIRECTORY_SEPARATOR . $group . '.php';
                $targetFile = $localeDir . DIRECTORY_SEPARATOR . $group . '.php';

                $fallback = $this->files->exists($fallbackFile) ? $this->files->getRequire($fallbackFile) : [];
                $target = $this->files->exists($targetFile) ? $this->files->getRequire($targetFile) : [];

                $meta = $this->loadMetadata($group, $locale);

                if (! is_array($fallback)) {
                    $fallback = [];
                }

                if (! is_array($target)) {
                    $target = [];
                }

                $fallbackCount = count($fallback);
                $targetCount = 0;
                $pendingCount = 0;

                foreach ($fallback as $key => $_) {
                    if (! is_string($key)) {
                        continue;
                    }

                    if (array_key_exists($key, $target) && is_string($target[$key]) && $target[$key] !== '') {
                        $targetCount++;

                        $fullKey = $group . '.' . $key;
                        if (isset($meta[$fullKey]['status']) && $meta[$fullKey]['status'] === 'pending') {
                            $pendingCount++;

                            $pendingItems[] = [
                                'group' => $group,
                                'key' => $key,
                                'full_key' => $fullKey,
                                'locale' => $locale,
                                'value' => $target[$key],
                            ];
                        }
                    }
                }

                $totalFallback += $fallbackCount;
                $totalTarget += $targetCount;
                $totalPending += $pendingCount;

                $percent = $fallbackCount > 0 ? ($targetCount / $fallbackCount) * 100 : 100.0;

                $groupStats[] = [
                    'group' => $group,
                    'translated' => $targetCount,
                    'pending' => $pendingCount,
                    'total' => $fallbackCount,
                    'percent' => $percent,
                ];
            }

            $overallPercent = $totalFallback > 0 ? ($totalTarget / $totalFallback) * 100 : 100.0;

            $data[] = [
                'locale' => $locale,
                'total_translated' => $totalTarget,
                'total_keys' => $totalFallback,
                'total_pending' => $totalPending,
                'percent' => $overallPercent,
                'groups' => $groupStats,
                'pending_items' => $pendingItems,
            ];
        }

        return $this->viewFactory->make('polyglot::dashboard', [
            'locales' => $data,
            'fallback' => $fallbackLocale,
        ]);
    }

    /**
     * @return array<string, array{status?: string}>
     */
    private function loadMetadata(string $group, string $locale): array
    {
        $storagePath = storage_path('polyglot/meta');
        $metaFile = sprintf('%s/%s/%s.php', rtrim($storagePath, '/'), $locale, $group);

        if (! $this->files->exists($metaFile)) {
            return [];
        }

        $loaded = $this->files->getRequire($metaFile);

        return is_array($loaded) ? $loaded : [];
    }

    /**
     * @return string[]
     */
    private function discoverLocales(Filesystem $files, string $langPath): array
    {
        if (! $files->isDirectory($langPath)) {
            return [];
        }

        $directories = $files->directories($langPath);

        $locales = [];

        foreach ($directories as $directory) {
            $locales[] = basename($directory);
        }

        sort($locales);

        return $locales;
    }

    /**
     * @return string[]
     */
    private function discoverGroups(Filesystem $files, string $localePath): array
    {
        if (! $files->isDirectory($localePath)) {
            return [];
        }

        $filesInDir = $files->files($localePath);

        $groups = [];

        foreach ($filesInDir as $file) {
            $name = $file->getFilename();

            if (! str_ends_with($name, '.php')) {
                continue;
            }

            $groups[] = substr($name, 0, -4);
        }

        sort($groups);

        return $groups;
    }
}
