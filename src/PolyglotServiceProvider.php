<?php

declare(strict_types=1);

namespace LaravelPolyglot;

use Illuminate\Contracts\Translation\Loader as LoaderContract;
use Illuminate\Contracts\Translation\Translator as TranslatorContract;
use Illuminate\Support\ServiceProvider;
use LaravelPolyglot\Console\CleanCommand;
use LaravelPolyglot\Console\ScanCommand;
use LaravelPolyglot\Console\StatusCommand;
use LaravelPolyglot\Console\TranslateCommand;
use LaravelPolyglot\Services\ContextScanner;
use LaravelPolyglot\Services\TranslationEngine;
use LaravelPolyglot\Translation\PolyglotFileLoader;
use LaravelPolyglot\Translation\PolyglotTranslator;
use LaravelPolyglot\TranslatorDrivers\DummyTranslator;
use LaravelPolyglot\TranslatorDrivers\OpenAiTranslator;
use LaravelPolyglot\TranslatorDrivers\TranslatorDriver;

final class PolyglotServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/polyglot.php', 'polyglot');

        $this->app->singleton(TranslatorDriver::class, function ($app): TranslatorDriver {
            $driver = config('polyglot.driver', 'dummy');

            if ($driver === 'dummy') {
                return new DummyTranslator();
            }

            if ($driver === 'openai') {
                $config = (array) config('polyglot.openai', []);

                $apiKey = (string) ($config['api_key'] ?? '');
                $model = (string) ($config['model'] ?? '');
                $baseUrl = $config['base_url'] ?? null;

                if ($apiKey === '' || $model === '') {
                    // Fail closed to the dummy driver if OpenAI is misconfigured.
                    return new DummyTranslator();
                }

                return new OpenAiTranslator(
                    apiKey: $apiKey,
                    model: $model,
                    baseUrl: $baseUrl !== null ? (string) $baseUrl : null,
                );
            }

            // Unknown driver: fallback to dummy to avoid runtime failures.
            return new DummyTranslator();
        });

        $this->app->singleton(TranslationEngine::class, function ($app): TranslationEngine {
            return new TranslationEngine(
                driver: $app->make(TranslatorDriver::class),
                files: $app['files'],
                cacheFactory: $app['cache'],
                langPath: $app['path.lang'],
            );
        });

        $this->app->singleton(ContextScanner::class, function ($app): ContextScanner {
            return new ContextScanner(
                files: $app['files'],
                basePath: $app->basePath(),
            );
        });

        $this->app->singleton(LoaderContract::class, function ($app): LoaderContract {
            $filesystem = $app['files'];
            $langPath = $app['path.lang'];

            return new PolyglotFileLoader(
                files: $filesystem,
                path: $langPath,
                engine: $app->make(TranslationEngine::class),
            );
        });

        $this->app->singleton('translator', function ($app): TranslatorContract {
            return new PolyglotTranslator(
                loader: $app->make(LoaderContract::class),
                locale: $app['config']['app.locale'],
                engine: $app->make(TranslationEngine::class),
                scanner: $app->make(ContextScanner::class),
            );
        });

        $this->app->alias('translator', TranslatorContract::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/polyglot.php' => $this->app->configPath('polyglot.php'),
        ], 'polyglot-config');

        if (config('polyglot.ui.enabled')) {
            $this->loadRoutesFrom(__DIR__ . '/Routes/polyglot.php');
            $this->loadViewsFrom(__DIR__ . '/../resources/views', 'polyglot');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                CleanCommand::class,
                StatusCommand::class,
                TranslateCommand::class,
                ScanCommand::class,
            ]);
        }
    }
}
