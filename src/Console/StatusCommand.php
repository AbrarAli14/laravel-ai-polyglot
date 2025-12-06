<?php

declare(strict_types=1);

namespace LaravelPolyglot\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

final class StatusCommand extends Command
{
    protected $signature = 'polyglot:status
        {locale : Target locale (e.g. es)}';

    protected $description = 'Show translation coverage for a target locale compared to the fallback locale.';

    public function handle(Filesystem $files): int
    {
        $targetLocale = (string) $this->argument('locale');
        $fallbackLocale = (string) config('app.fallback_locale');

        if ($targetLocale === '') {
            $this->error('Locale is required.');
            return self::FAILURE;
        }

        $langPath = rtrim(app()->langPath(), '/');

        $fallbackDir = $langPath . DIRECTORY_SEPARATOR . $fallbackLocale;
        $targetDir = $langPath . DIRECTORY_SEPARATOR . $targetLocale;

        if (! $files->isDirectory($fallbackDir)) {
            $this->error(sprintf('Fallback locale directory [%s] does not exist.', $fallbackDir));
            return self::FAILURE;
        }

        $groups = $this->discoverGroups($files, $fallbackDir);

        if ($groups === []) {
            $this->warn(sprintf('No groups found for fallback locale [%s].', $fallbackLocale));
            return self::SUCCESS;
        }

        $totalFallback = 0;
        $totalTarget = 0;

        $this->line(sprintf('Status for locale [%s] (fallback: [%s])', $targetLocale, $fallbackLocale));
        $this->newLine();

        foreach ($groups as $group) {
            $fallbackFile = $fallbackDir . DIRECTORY_SEPARATOR . $group . '.php';
            $targetFile = $targetDir . DIRECTORY_SEPARATOR . $group . '.php';

            $fallback = $files->exists($fallbackFile) ? $files->getRequire($fallbackFile) : [];
            $target = $files->exists($targetFile) ? $files->getRequire($targetFile) : [];

            if (! is_array($fallback)) {
                $fallback = [];
            }

            if (! is_array($target)) {
                $target = [];
            }

            $fallbackCount = count($fallback);
            $targetCount = 0;

            foreach ($fallback as $key => $_) {
                if (! is_string($key)) {
                    continue;
                }

                if (array_key_exists($key, $target) && is_string($target[$key]) && $target[$key] !== '') {
                    $targetCount++;
                }
            }

            $totalFallback += $fallbackCount;
            $totalTarget += $targetCount;

            $percent = $fallbackCount > 0 ? ($targetCount / $fallbackCount) * 100 : 100.0;

            $this->line(sprintf(
                '  [%s] %d / %d keys translated (%.1f%%)',
                $group,
                $targetCount,
                $fallbackCount,
                $percent,
            ));
        }

        $this->newLine();

        $overallPercent = $totalFallback > 0 ? ($totalTarget / $totalFallback) * 100 : 100.0;

        $this->info(sprintf(
            'Total: %d / %d keys translated (%.1f%%) for locale [%s].',
            $totalTarget,
            $totalFallback,
            $overallPercent,
            $targetLocale,
        ));

        return self::SUCCESS;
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
}
