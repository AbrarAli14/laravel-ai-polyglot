<?php

declare(strict_types=1);

namespace LaravelPolyglot\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;

final class ScanCommand extends Command
{
    protected $signature = 'polyglot:scan
        {--group=* : Limit to specific groups (e.g. messages, auth).}
        {--dry-run : Only report missing keys without writing any files.}';

    protected $description = 'Scan Blade views for __() usages and ensure keys exist in the fallback locale files.';

    public function handle(Filesystem $files): int
    {
        $fallbackLocale = (string) config('app.fallback_locale');
        $langPath = rtrim(app()->langPath(), '/');
        $basePath = base_path();

        if ($fallbackLocale === '') {
            $this->error('app.fallback_locale is not configured.');
            return self::FAILURE;
        }

        $viewsPath = $basePath . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'views';

        if (! $files->isDirectory($viewsPath)) {
            $this->warn('No resources/views directory found.');
            return self::SUCCESS;
        }

        $groupsFilter = (array) $this->option('group');
        $groupsFilter = array_filter($groupsFilter, static fn ($g): bool => is_string($g) && $g !== '');

        $dryRun = (bool) $this->option('dry-run');

        $finder = new Finder();
        $finder->files()->in($viewsPath)->name('*.blade.php');

        /** @var array<string, array<string, true>> $missing */
        $missing = [];

        foreach ($finder as $file) {
            $contents = $file->getContents();

            if ($contents === '') {
                continue;
            }

            if (! preg_match_all("/__\(\s*['\"]([^'\"]+)['\"]/", $contents, $matches)) {
                continue;
            }

            foreach ($matches[1] as $fullKey) {
                if (! is_string($fullKey) || $fullKey === '') {
                    continue;
                }

                if (! str_contains($fullKey, '.')) {
                    continue;
                }

                [$group, $key] = explode('.', $fullKey, 2);

                if ($group === '' || $key === '') {
                    continue;
                }

                if ($groupsFilter !== [] && ! in_array($group, $groupsFilter, true)) {
                    continue;
                }

                $fallbackFile = sprintf('%s/%s/%s.php', $langPath, $fallbackLocale, $group);

                $existing = [];

                if ($files->exists($fallbackFile)) {
                    $loaded = $files->getRequire($fallbackFile);

                    if (is_array($loaded)) {
                        $existing = $loaded;
                    }
                }

                if (array_key_exists($key, $existing)) {
                    continue;
                }

                $missing[$group][$key] = true;
            }
        }

        if ($missing === []) {
            $this->info('No missing keys found.');
            return self::SUCCESS;
        }

        foreach ($missing as $group => $keys) {
            $this->info(sprintf('Group [%s]: %d missing keys.', $group, count($keys)));

            if ($dryRun) {
                continue;
            }

            $fallbackFile = sprintf('%s/%s/%s.php', $langPath, $fallbackLocale, $group);

            $existing = [];

            if ($files->exists($fallbackFile)) {
                $loaded = $files->getRequire($fallbackFile);

                if (is_array($loaded)) {
                    $existing = $loaded;
                }
            }

            foreach (array_keys($keys) as $key) {
                if (! array_key_exists($key, $existing)) {
                    $existing[$key] = $key;
                }
            }

            $directory = dirname($fallbackFile);

            if (! $files->isDirectory($directory)) {
                $files->makeDirectory($directory, 0755, true);
            }

            $files->put($fallbackFile, "<?php\n\nreturn " . var_export($existing, true) . ";\n");
        }

        $this->info('Scan complete. Missing keys have been added to fallback locale files.');

        return self::SUCCESS;
    }
}
