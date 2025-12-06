<?php

declare(strict_types=1);

namespace LaravelPolyglot\TranslatorDrivers;

final class DummyTranslator implements TranslatorDriver
{
    public function translate(
        string $key,
        string $sourceText,
        string $sourceLocale,
        string $targetLocale,
        array $context = [],
        array $glossary = [],
        ?string $tone = null,
    ): string {
        return sprintf('[%s] %s', $targetLocale, $sourceText !== '' ? $sourceText : $key);
    }
}
