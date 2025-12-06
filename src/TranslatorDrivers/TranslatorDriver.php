<?php

declare(strict_types=1);

namespace LaravelPolyglot\TranslatorDrivers;

interface TranslatorDriver
{
    public function translate(
        string $key,
        string $sourceText,
        string $sourceLocale,
        string $targetLocale,
        array $context = [],
        array $glossary = [],
        ?string $tone = null,
    ): string;
}
