<?php

declare(strict_types=1);

namespace LaravelPolyglot\Http\Controllers;

use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class InlineUpdateController
{
    public function __construct(
        private readonly Filesystem $files,
    ) {
    }

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'group' => ['required', 'string'],
            'key' => ['required', 'string'],
            'locale' => ['required', 'string'],
            'value' => ['required', 'string'],
        ]);

        $group = $validated['group'];
        $key = $validated['key'];
        $locale = $validated['locale'];
        $value = $validated['value'];

        $langPath = app()->langPath();

        $path = sprintf('%s/%s/%s.php', rtrim($langPath, '/'), $locale, $group);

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

        $translations[$key] = $value;

        $directory = \dirname($path);

        if (! $this->files->isDirectory($directory)) {
            $this->files->makeDirectory($directory, 0755, true);
        }

        $this->files->put($path, "<?php\n\nreturn " . var_export($translations, true) . ";\n");

        $this->markMetadataStatus($group, $locale, $key, 'approved');

        return new JsonResponse(['status' => 'ok']);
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
