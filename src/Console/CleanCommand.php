<?php

declare(strict_types=1);

namespace LaravelPolyglot\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;

final class CleanCommand extends Command
{
    protected $signature = 'polyglot:clean
        {--locale=* : Locale(s) to clean. If omitted, all locales under lang/ are processed.}
        {--dry-run : Only report unused keys without modifying any files.}';

    protected $description = 'Scan for unused translation keys and move them to lang/archive.';

    public function handle(Filesystem $files): int
    {
        $basePath = base_path();
        $langPath = app()->langPath();

        $usedKeys = $this->collectUsedKeys($basePath);

        $locales = (array) $this->option('locale');
        $locales = array_filter($locales, static fn (string $locale): bool => $locale !== '');

        if ($locales === []) {
            $locales = $this->discoverLocales($files, $langPath);
        }

        if ($locales === []) {
            $this->warn('No locales found under the lang/ directory.');
            return self::SUCCESS;
        }

        $dryRun = (bool) $this->option('dry-run');

        $totalRemoved = 0;

        foreach ($locales as $locale) {
            $localePath = $langPath . DIRECTORY_SEPARATOR . $locale;

            if (! $files->isDirectory($localePath)) {
                $this->warn(sprintf('Skipping locale [%s]: directory does not exist.', $locale));
                continue;
            }

            $groups = $this->discoverGroups($files, $localePath);

            foreach ($groups as $group) {
                $filePath = $localePath . DIRECTORY_SEPARATOR . $group . '.php';

                $data = $files->getRequire($filePath);

                if (! is_array($data)) {
                    $this->warn(sprintf('Skipping [%s.%s]: file did not return an array.', $locale, $group));
                    continue;
                }

                [$kept, $removed] = $this->partitionKeys($data, $usedKeys, $group);

                if ($removed === []) {
                    continue;
                }

                $removedCount = count($removed);
                $totalRemoved += $removedCount;

                $this->info(sprintf('Locale [%s], group [%s]: found %d unused keys.', $locale, $group, $removedCount));

                if ($dryRun) {
                    continue;
                }

                $this->archiveKeys($files, $langPath, $locale, $group, $removed);

                $files->put($filePath, "<?php\n\nreturn " . var_export($kept, true) . ";\n");
            }
        }

        if ($totalRemoved === 0) {
            $this->info('No unused keys found.');
        } else {
            $this->info(sprintf('Done. Archived %d unused keys.', $totalRemoved));
        }

        return self::SUCCESS;
    }

    /**
     * @return array<string, true>
     */
    private function collectUsedKeys(string $basePath): array
    {
        $finder = new Finder();

        $paths = [
            $basePath . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'views',
            $basePath . DIRECTORY_SEPARATOR . 'app',
        ];

        $paths = array_filter($paths, static fn (string $path): bool => is_dir($path));

        if ($paths === []) {
            return [];
        }

        $finder->files()->in($paths)->name(['*.php', '*.blade.php']);

        $used = [];

        $pattern = "/__\(\s*['\"]([^'\"]+)['\"]/";

        foreach ($finder as $file) {
            $contents = $file->getContents();

            if ($contents === '') {
                continue;
            }

            if (preg_match_all($pattern, $contents, $matches)) {
                foreach ($matches[1] as $key) {
                    if (! is_string($key) || $key === '') {
                        continue;
                    }

                    $used[$key] = true;
                }
            }
        }

        return $used;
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

    /**
     * @param array<string, mixed> $data
     * @param array<string, true> $usedKeys
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function partitionKeys(array $data, array $usedKeys, string $group): array
    {
        $kept = [];
        $removed = [];

        foreach ($data as $key => $value) {
            if (! is_string($key)) {
                $kept[$key] = $value;
                continue;
            }

            $fullKey = $group . '.' . $key;

            if (isset($usedKeys[$fullKey])) {
                $kept[$key] = $value;
            } else {
                $removed[$key] = $value;
            }
        }

        return [$kept, $removed];
    }

    /**
     * @param array<string, mixed> $removed
     */
    private function archiveKeys(Filesystem $files, string $langPath, string $locale, string $group, array $removed): void
    {
        $archiveDir = $langPath . DIRECTORY_SEPARATOR . 'archive' . DIRECTORY_SEPARATOR . $locale;

        if (! $files->isDirectory($archiveDir)) {
            $files->makeDirectory($archiveDir, 0755, true);
        }

        $archiveFile = $archiveDir . DIRECTORY_SEPARATOR . $group . '.php';

        $existing = [];

        if ($files->exists($archiveFile)) {
            $loaded = $files->getRequire($archiveFile);

            if (is_array($loaded)) {
                $existing = $loaded;
            }
        }

        $merged = array_merge($existing, $removed);

        $files->put($archiveFile, "<?php\n\nreturn " . var_export($merged, true) . ";\n");
    }
}
