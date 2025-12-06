<?php

declare(strict_types=1);

namespace LaravelPolyglot\Translation;

use Illuminate\Contracts\Translation\Loader as LoaderContract;
use Illuminate\Translation\Translator;
use LaravelPolyglot\Services\ContextScanner;
use LaravelPolyglot\Services\TranslationEngine;

final class PolyglotTranslator extends Translator
{
    public function __construct(
        LoaderContract $loader,
        string $locale,
        private readonly TranslationEngine $engine,
        private readonly ContextScanner $scanner,
    ) {
        parent::__construct($loader, $locale);
    }

    public function get($key, array $replace = [], $locale = null, $fallback = true): string
    {
        $result = parent::get($key, $replace, $locale, $fallback);

        if ($result !== $key) {
            return $result;
        }

        if (! is_string($key) || $key === '') {
            return $result;
        }

        $locale = $locale ?? $this->locale;
        $fallbackLocale = (string) config('app.fallback_locale');

        if ($fallbackLocale === '' || $fallbackLocale === $locale) {
            return $result;
        }

        if (! str_contains($key, '.')) {
            return $result;
        }

        [$group, $item] = explode('.', $key, 2);

        if ($group === '' || $item === '') {
            return $result;
        }

        $fallbackText = parent::get($key, $replace, $fallbackLocale, false);

        if ($fallbackText === $key) {
            return $result;
        }

        $usages = $this->scanner->findUsages($group, $item);

        $context = [
            'usages' => $usages,
        ];

        $this->engine->translateKey(
            key: $item,
            group: $group,
            sourceLocale: $fallbackLocale,
            targetLocale: (string) $locale,
            fallbackText: (string) $fallbackText,
            context: $context,
        );

        return parent::get($key, $replace, $locale, false);
    }
}
