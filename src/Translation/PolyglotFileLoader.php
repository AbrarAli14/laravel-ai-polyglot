<?php

declare(strict_types=1);

namespace LaravelPolyglot\Translation;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Translation\FileLoader;
use LaravelPolyglot\Services\TranslationEngine;

final class PolyglotFileLoader extends FileLoader
{
    public function __construct(
        Filesystem $files,
        string $path,
        private readonly ?TranslationEngine $engine = null,
    ) {
        parent::__construct($files, $path);
    }

    public function load($locale, $group, $namespace = null): array
    {
        $lines = parent::load($locale, $group, $namespace);

        if ($this->engine === null) {
            return $lines;
        }

        $fallbackLocale = (string) config('app.fallback_locale');

        if ($fallbackLocale === '' || $fallbackLocale === $locale) {
            return $lines;
        }

        if (! empty($lines)) {
            return $lines;
        }

        $fallbackLines = parent::load($fallbackLocale, $group, $namespace);

        if (empty($fallbackLines)) {
            return $lines;
        }

        foreach ($fallbackLines as $key => $value) {
            if (! is_string($key)) {
                continue;
            }

            if (! is_string($value)) {
                continue;
            }

            $this->engine->translateKey(
                key: $key,
                group: $group,
                sourceLocale: $fallbackLocale,
                targetLocale: $locale,
                fallbackText: $value,
                context: [],
            );
        }

        return parent::load($locale, $group, $namespace);
    }
}
