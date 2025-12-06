<?php

declare(strict_types=1);

namespace LaravelPolyglot\TranslatorDrivers;

final class OpenAiTranslator implements TranslatorDriver
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
        private readonly ?string $baseUrl = null,
    ) {
    }

    public function translate(
        string $key,
        string $sourceText,
        string $sourceLocale,
        string $targetLocale,
        array $context = [],
        array $glossary = [],
        ?string $tone = null,
    ): string {
        $systemPrompt = $this->buildSystemPrompt($tone, $glossary);
        $userPrompt = $this->buildUserPrompt($key, $sourceText, $sourceLocale, $targetLocale, $context);
        $fallback = sprintf('[%s via openai] %s', $targetLocale, $sourceText !== '' ? $sourceText : $key);

        $endpoint = rtrim($this->baseUrl ?? 'https://api.openai.com/v1', '/') . '/chat/completions';

        $payload = [
            'model' => $this->model,
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userPrompt],
            ],
            'temperature' => 0.2,
        ];

        try {
            $ch = \curl_init($endpoint);

            if ($ch === false) {
                return $fallback;
            }

            $headers = [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->apiKey,
            ];

            \curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR),
            ]);

            $raw = \curl_exec($ch);

            if ($raw === false) {
                \curl_close($ch);
                return $fallback;
            }

            $httpCode = (int) \curl_getinfo($ch, CURLINFO_HTTP_CODE);
            \curl_close($ch);

            if ($httpCode < 200 || $httpCode >= 300) {
                return $fallback;
            }

            /** @var array<string, mixed> $decoded */
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

            if (! isset($decoded['choices'][0]['message']['content'])) {
                return $fallback;
            }

            $content = (string) $decoded['choices'][0]['message']['content'];

            $content = trim($content);

            return $content !== '' ? $content : $fallback;
        } catch (\Throwable) {
            return $fallback;
        }
    }

    private function buildSystemPrompt(?string $tone, array $glossary): string
    {
        $toneDescription = match ($tone) {
            'casual' => 'Use a casual, friendly tone suitable for modern web and SaaS UIs.',
            'formal' => 'Use a polite, formal tone suitable for business and enterprise UIs.',
            'playful' => 'Use a playful and light-hearted tone, but keep UI labels clear.',
            'business' => 'Use a professional, concise business tone.',
            default => 'Use a neutral, natural tone suitable for general web applications.',
        };

        $glossaryRules = [];

        foreach ($glossary as $term => $rule) {
            $glossaryRules[] = sprintf('- Term "%s": always render as "%s" in the target language (do not translate the semantics).', (string) $term, (string) $rule);
        }

        $glossarySection = $glossaryRules === []
            ? 'There is no specific glossary. Use standard UI terminology.'
            : "Glossary rules (must be respected):\n" . implode("\n", $glossaryRules);

        return <<<PROMPT
You are a professional localization system for a Laravel application.
{$toneDescription}

{$glossarySection}

Rules:
- Always return ONLY the translated label, without quotes or explanations.
- Translate UI strings in a way that matches common conventions in the target language.
- Prefer short, actionable labels for buttons and links.
- Respect the provided usage context and HTML snippets.
PROMPT;
    }

    private function buildUserPrompt(
        string $key,
        string $sourceText,
        string $sourceLocale,
        string $targetLocale,
        array $context,
    ): string {
        $usages = $context['usages'] ?? [];

        $usageLines = [];

        foreach ($usages as $index => $usage) {
            $file = (string) ($usage['file'] ?? '');
            $snippet = (string) ($usage['snippet'] ?? '');

            $usageLines[] = sprintf(
                "Usage %d:\n- File: %s\n- Snippet: %s",
                $index + 1,
                $file,
                $snippet,
            );
        }

        if ($usageLines === []) {
            $usageSection = 'No specific code usages were found. Assume this is a generic UI label.';
        } else {
            $usageSection = "Code usages:\n" . implode("\n\n", $usageLines);
        }

        $escapedSource = str_replace(["\r", "\n"], ' ', $sourceText);

        return <<<PROMPT
Translate the following Laravel translation key to {$targetLocale}.

Key: {$key}
Source locale: {$sourceLocale}
Target locale: {$targetLocale}
Source text: {$escapedSource}

{$usageSection}

Return only the translated text.
PROMPT;
    }
}
