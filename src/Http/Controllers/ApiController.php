<?php

declare(strict_types=1);

namespace LaravelPolyglot\Http\Controllers;

use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class ApiController extends Controller
{
    public function __construct(
        private readonly Filesystem $files,
        private readonly ResponseFactory $responseFactory,
    ) {
    }

    public function pending(Request $request): JsonResponse
    {
        $locale = (string) $request->query('locale', config('app.locale'));
        $langPath = (string) app('path.lang');

        $fallbackLocale = (string) config('app.fallback_locale');
        $fallbackDir = rtrim($langPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $fallbackLocale;
        $localeDir = rtrim($langPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $locale;

        $items = [];

        if ($this->files->isDirectory($fallbackDir)) {
            foreach ($this->files->files($fallbackDir) as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $group = $file->getBasename('.php');
                $fallbackFile = $fallbackDir . DIRECTORY_SEPARATOR . $group . '.php';
                $targetFile = $localeDir . DIRECTORY_SEPARATOR . $group . '.php';

                $fallback = $this->files->exists($fallbackFile) ? $this->files->getRequire($fallbackFile) : [];
                $target = $this->files->exists($targetFile) ? $this->files->getRequire($targetFile) : [];

                if (! is_array($fallback)) {
                    $fallback = [];
                }

                if (! is_array($target)) {
                    $target = [];
                }

                $meta = $this->loadMetadata($group, $locale);

                foreach ($fallback as $key => $source) {
                    if (! is_string($key)) {
                        continue;
                    }

                    if (! array_key_exists($key, $target) || ! is_string($target[$key]) || $target[$key] === '') {
                        continue;
                    }

                    $fullKey = $group . '.' . $key;
                    $status = $meta[$fullKey]['status'] ?? null;

                    if ($status !== 'pending') {
                        continue;
                    }

                    $items[] = [
                        'group' => $group,
                        'key' => $key,
                        'full_key' => $fullKey,
                        'locale' => $locale,
                        'source' => $source,
                        'value' => $target[$key],
                        'status' => $status,
                    ];
                }
            }
        }

        return new JsonResponse(['data' => $items]);
    }

    public function bulkApprove(Request $request): JsonResponse
    {
        $payload = (array) $request->input('items', []);

        foreach ($payload as $item) {
            if (! is_array($item)) {
                continue;
            }

            $group = (string) ($item['group'] ?? '');
            $key = (string) ($item['key'] ?? '');
            $locale = (string) ($item['locale'] ?? '');
            $value = (string) ($item['value'] ?? '');

            if ($group === '' || $key === '' || $locale === '') {
                continue;
            }

            $langPath = (string) app('path.lang');
            $path = sprintf('%s/%s/%s.php', rtrim($langPath, '/'), $locale, $group);

            $translations = [];

            if ($this->files->exists($path)) {
                $loaded = $this->files->getRequire($path);

                if (is_array($loaded)) {
                    $translations = $loaded;
                }
            }

            $translations[$key] = $value;

            $directory = \dirname($path);

            if (! $this->files->isDirectory($directory)) {
                $this->files->makeDirectory($directory, 0755, true);
            }

            $this->files->put($path, "<?php\n\nreturn " . var_export($translations, true) . ";\n");

            $this->markMetadataStatus($group, $locale, $key, 'approved');
        }

        return new JsonResponse(['status' => 'ok']);
    }

    public function import(Request $request): JsonResponse
    {
        $items = (array) $request->input('items', []);

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $group = (string) ($item['group'] ?? '');
            $key = (string) ($item['key'] ?? '');
            $locale = (string) ($item['locale'] ?? '');
            $value = (string) ($item['value'] ?? '');
            $status = (string) ($item['status'] ?? 'approved');

            if ($group === '' || $key === '' || $locale === '') {
                continue;
            }

            $langPath = (string) app('path.lang');
            $path = sprintf('%s/%s/%s.php', rtrim($langPath, '/'), $locale, $group);

            $translations = [];

            if ($this->files->exists($path)) {
                $loaded = $this->files->getRequire($path);

                if (is_array($loaded)) {
                    $translations = $loaded;
                }
            }

            $translations[$key] = $value;

            $directory = \dirname($path);

            if (! $this->files->isDirectory($directory)) {
                $this->files->makeDirectory($directory, 0755, true);
            }

            $this->files->put($path, "<?php\n\nreturn " . var_export($translations, true) . ";\n");

            $this->markMetadataStatus($group, $locale, $key, $status);
        }

        return new JsonResponse(['status' => 'ok']);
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
