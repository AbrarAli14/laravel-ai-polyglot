<?php

declare(strict_types=1);

namespace LaravelPolyglot\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use LaravelPolyglot\Services\ContextScanner;
use LaravelPolyglot\Services\TranslationEngine;

final class TranslateCommand extends Command
{
    protected $signature = 'polyglot:translate
        {target : Target locale (e.g. es)}
        {--group=* : Translation group(s) to translate (e.g. auth, messages). If omitted, all groups for the fallback locale are used.}
        {--limit=0 : Maximum number of NEW keys to translate in this run (0 = no limit).}
        {--route=* : Logical route scope(s) to limit scanned files. Mapped to paths via polyglot.route_paths config.}
        {--path=* : Relative paths (from base path) to limit scanned files, e.g. resources/views/vendor/filament}
        {--dry-run : Only report what would be translated without calling the translator or writing files.}';

    protected $description = 'Pre-generate translations for a target locale using Laravel-Polyglot.';

    public function handle(TranslationEngine $engine, Filesystem $files, ContextScanner $scanner): int
    {
        $targetLocale = (string) $this->argument('target');
        $fallbackLocale = (string) config('app.fallback_locale');

        if ($targetLocale === '') {
            $this->error('Target locale is required.');
            return self::FAILURE;
        }

        if ($fallbackLocale === '') {
            $this->error('app.fallback_locale is not configured.');
            return self::FAILURE;
        }

        if ($targetLocale === $fallbackLocale) {
            $this->error('Target locale cannot be the same as the fallback locale.');
            return self::FAILURE;
        }

        $langPath = rtrim((string) config('paths.lang', app()->langPath()), '/');

        $limitPaths = $this->buildLimitPaths();

        $dryRun = (bool) $this->option('dry-run');

        $groups = (array) $this->option('group');
        if ($groups === [] || $groups === ['']) {
            $groups = $this->discoverGroups($files, $langPath, $fallbackLocale);
        }

        if ($groups === []) {
            $this->warn(sprintf('No groups found for fallback locale [%s].', $fallbackLocale));
            return self::SUCCESS;
        }

        $totalNew = 0;
        $totalExisting = 0;

        foreach ($groups as $group) {
            $fallbackFile = sprintf('%s/%s/%s.php', $langPath, $fallbackLocale, $group);

            if (! $files->exists($fallbackFile)) {
                $this->warn(sprintf('Skipping group [%s]: file not found for fallback locale [%s].', $group, $fallbackLocale));
                continue;
            }

            $lines = $files->getRequire($fallbackFile);

            if (! is_array($lines)) {
                $this->warn(sprintf('Skipping group [%s]: file did not return an array.', $group));
                continue;
            }

            $targetFile = sprintf('%s/%s/%s.php', $langPath, $targetLocale, $group);
            $existingTarget = [];

            if ($files->exists($targetFile)) {
                $loadedTarget = $files->getRequire($targetFile);

                if (is_array($loadedTarget)) {
                    $existingTarget = $loadedTarget;
                }
            }

            $groupNew = 0;
            $groupExisting = 0;

            $limit = (int) $this->option('limit');

            foreach ($lines as $key => $value) {
                if (! is_string($key) || ! is_string($value)) {
                    continue;
                }

                $alreadyHas = array_key_exists($key, $existingTarget)
                    && is_string($existingTarget[$key])
                    && $existingTarget[$key] !== '';

                if ($alreadyHas) {
                    $groupExisting++;
                    $totalExisting++;

                    if ($dryRun) {
                        continue;
                    }

                    continue;
                }

                if ($limit > 0 && $groupNew >= $limit) {
                    continue;
                }

                $usages = $scanner->findUsages($group, $key, $limitPaths);

                if ($limitPaths !== null && $limitPaths !== [] && $usages === []) {
                    // Skip keys that are not used under the selected routes/paths.
                    continue;
                }

                if (! $dryRun) {
                    $context = [
                        'usages' => $usages,
                    ];

                    $engine->translateKey(
                        key: $key,
                        group: $group,
                        sourceLocale: $fallbackLocale,
                        targetLocale: $targetLocale,
                        fallbackText: $value,
                        context: $context,
                    );
                }

                $groupNew++;
                $totalNew++;
            }

            $this->info(sprintf(
                'Translated group [%s] from [%s] to [%s]: %d new, %d existing.',
                $group,
                $fallbackLocale,
                $targetLocale,
                $groupNew,
                $groupExisting,
            ));
        }

        $this->info(sprintf(
            'Done. %d new translations, %d already existed for locale [%s].',
            $totalNew,
            $totalExisting,
            $targetLocale,
        ));

        return self::SUCCESS;
    }

    /**
     * @return string[]
     */
    private function discoverGroups(Filesystem $files, string $langPath, string $fallbackLocale): array
    {
        $directory = sprintf('%s/%s', $langPath, $fallbackLocale);

        if (! $files->isDirectory($directory)) {
            return [];
        }

        $filesInDir = $files->files($directory);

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
     * @return string[]|null
     */
    private function buildLimitPaths(): ?array
    {
        $basePath = base_path();

        $rawPaths = (array) $this->option('path');
        $routeScopes = (array) $this->option('route');

        $paths = [];

        foreach ($rawPaths as $path) {
            if (! is_string($path) || $path === '') {
                continue;
            }

            $absolute = $basePath . DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR);
            $paths[] = $absolute;
        }

        if ($routeScopes !== []) {
            $routePathMap = (array) config('polyglot.route_paths', []);

            foreach ($routeScopes as $scope) {
                if (! is_string($scope) || $scope === '') {
                    continue;
                }

                if (! array_key_exists($scope, $routePathMap)) {
                    $this->warn(sprintf('No path mapping configured for route scope [%s] in polyglot.route_paths.', $scope));
                    continue;
                }

                $mapped = $routePathMap[$scope];
                $relatives = is_array($mapped) ? $mapped : [$mapped];

                foreach ($relatives as $relative) {
                    if (! is_string($relative) || $relative === '') {
                        continue;
                    }

                    $absolute = $basePath . DIRECTORY_SEPARATOR . ltrim($relative, DIRECTORY_SEPARATOR);
                    $paths[] = $absolute;
                }
            }
        }

        if ($paths === []) {
            return null;
        }

        return $paths;
    }
}
