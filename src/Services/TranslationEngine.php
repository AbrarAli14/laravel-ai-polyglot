<?php

declare(strict_types=1);

namespace LaravelPolyglot\Services;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Filesystem\Filesystem;
use LaravelPolyglot\TranslatorDrivers\TranslatorDriver;

final class TranslationEngine
{
    public function __construct(
        private readonly TranslatorDriver $driver,
        private readonly Filesystem $files,
        private readonly CacheFactory $cacheFactory,
        private readonly string $langPath,
    ) {
    }

    public function translateKey(
        string $key,
        string $group,
        string $sourceLocale,
        string $targetLocale,
        ?string $fallbackText = null,
        array $context = [],
    ): string {
        $cacheStore = config('polyglot.cache_store');
        $cache = $cacheStore ? $this->cacheFactory->store($cacheStore) : $this->cacheFactory->store();

        $cacheKey = sprintf('polyglot:%s:%s:%s:%s', $group, $key, $sourceLocale, $targetLocale);

        return $cache->rememberForever($cacheKey, function () use ($key, $group, $sourceLocale, $targetLocale, $fallbackText, $context): string {
            $sourceText = $fallbackText ?? $key;

            $reused = $this->findFromTranslationMemory($sourceText, $sourceLocale, $targetLocale);

            if ($reused !== null) {
                $this->persistTranslation($group, $targetLocale, $key, $reused, 'approved');

                return $reused;
            }

            $translated = $this->driver->translate(
                key: $key,
                sourceText: $sourceText,
                sourceLocale: $sourceLocale,
                targetLocale: $targetLocale,
                context: $context,
                glossary: config('polyglot.glossary', []),
                tone: config('polyglot.tone'),
            );

            $this->persistTranslation($group, $targetLocale, $key, $translated, 'pending');

            return $translated;
        });
    }

    private function persistTranslation(string $group, string $locale, string $key, string $value, string $statusForNew = 'pending'): void
    {
        $path = sprintf('%s/%s/%s.php', rtrim($this->langPath, '/'), $locale, $group);

        $translations = [];

        try {
            if ($this->files->exists($path)) {
                $existing = $this->files->getRequire($path);

                if (is_array($existing)) {
                    $translations = $existing;
                }
            }
        } catch (FileNotFoundException) {
            $translations = [];
        }

        $isNew = ! array_key_exists($key, $translations);

        $translations[$key] = $value;

        $directory = \dirname($path);

        if (! $this->files->isDirectory($directory)) {
            $this->files->makeDirectory($directory, 0755, true);
        }

        $this->files->put($path, "<?php\n\nreturn " . var_export($translations, true) . ";\n");

        if ($isNew) {
            $this->markMetadataStatus($group, $locale, $key, $statusForNew);
        }
    }

    private function findFromTranslationMemory(string $sourceText, string $sourceLocale, string $targetLocale): ?string
    {
        $langBase = rtrim($this->langPath, '/');
        $sourceDir = sprintf('%s/%s', $langBase, $sourceLocale);

        if (! $this->files->isDirectory($sourceDir)) {
            return null;
        }

        $groups = [];

        foreach ($this->files->files($sourceDir) as $file) {
            $extension = $file->getExtension();

            if ($extension !== 'php') {
                continue;
            }

            $groups[] = $file->getBasename('.php');
        }

        $bestMatch = null;

        foreach ($groups as $group) {
            $sourceFile = sprintf('%s/%s.php', $sourceDir, $group);
            $targetFile = sprintf('%s/%s/%s.php', $langBase, $targetLocale, $group);

            $source = $this->files->exists($sourceFile) ? $this->files->getRequire($sourceFile) : [];
            $target = $this->files->exists($targetFile) ? $this->files->getRequire($targetFile) : [];

            if (! is_array($source)) {
                $source = [];
            }

            if (! is_array($target)) {
                $target = [];
            }

            $meta = $this->loadMetadata($group, $targetLocale);

            foreach ($source as $k => $text) {
                if (! is_string($k) || ! is_string($text)) {
                    continue;
                }

                if ($this->normalize($text) !== $this->normalize($sourceText)) {
                    continue;
                }

                if (! array_key_exists($k, $target) || ! is_string($target[$k]) || $target[$k] === '') {
                    continue;
                }

                $fullKey = $group . '.' . $k;
                $status = $meta[$fullKey]['status'] ?? null;

                if ($status === 'approved') {
                    return $target[$k];
                }

                if ($bestMatch === null) {
                    $bestMatch = $target[$k];
                }
            }
        }

        return $bestMatch;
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

    private function normalize(string $value): string
    {
        $value = trim(mb_strtolower($value));
        $value = preg_replace('/[\s]+/u', ' ', $value) ?? $value;
        $value = preg_replace('/[.!?\-_,;:]+/u', '', $value) ?? $value;

        return $value;
    }

    private function markMetadataStatus(string $group, string $locale, string $key, string $status): void
    {
        $storagePath = storage_path('polyglot/meta');
        $directory = sprintf('%s/%s', rtrim($storagePath, '/'), $locale);

        if (! $this->files->isDirectory($directory)) {
            $this->files->makeDirectory($directory, 0755, true);
        }

        $metaFile = sprintf('%s/%s.php', $directory, $group);

        $meta = [];

        if ($this->files->exists($metaFile)) {
            $loaded = $this->files->getRequire($metaFile);

            if (is_array($loaded)) {
                $meta = $loaded;
            }
        }

        $fullKey = $group . '.' . $key;

        $meta[$fullKey] = ['status' => $status];

        $this->files->put($metaFile, "<?php\n\nreturn " . var_export($meta, true) . ";\n");
    }
}
