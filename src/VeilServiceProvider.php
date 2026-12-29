<?php

declare(strict_types=1);

namespace Ladumor\Veil;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\Validator;
use Ladumor\Veil\Commands\InstallCommand;
use Ladumor\Veil\Commands\ScanCommand;
use Ladumor\Veil\Contracts\Vault;
use Ladumor\Veil\Exceptions\VeilException;
use Ladumor\Veil\Rules\VeilRule;
use Ladumor\Veil\Vault\ArrayVault;
use Ladumor\Veil\Vault\CacheVault;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class VeilServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('veil')
            ->hasConfigFile()
            ->hasTranslations()
            ->hasCommands([InstallCommand::class, ScanCommand::class]);
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(Vault::class, static function (Container $app): Vault {
            /** @var array{driver?: string, store?: string|null, ttl?: int, prefix?: string, encrypt?: bool} $config */
            $config = (array) $app->make('config')->get('veil.vault', []);
            $driver = $config['driver'] ?? 'cache';

            return match ($driver) {
                'array' => new ArrayVault,
                'cache' => new CacheVault(
                    $app->make(CacheFactory::class)->store($config['store'] ?? null),
                    (int) ($config['ttl'] ?? 3600),
                    (string) ($config['prefix'] ?? 'veil:'),
                    ($config['encrypt'] ?? true) ? $app->make(StringEncrypter::class) : null,
                ),
                default => throw VeilException::unknownVaultDriver((string) $driver),
            };
        });

        $this->app->singleton(Veil::class, static function (Container $app): Veil {
            /** @var array<string, mixed> $config */
            $config = (array) $app->make('config')->get('veil', []);

            return new Veil($app->make(Vault::class), $config);
        });

        $this->registerAiIntegration();
    }

    /**
     * Only touches laravel/ai classes when the package is installed.
     */
    private function registerAiIntegration(): void
    {
        $titleAgent = 'Laravel\\Ai\\Agents\\ConversationTitleAgent';

        if (! class_exists($titleAgent) || ! (bool) $this->app->make('config')->get('veil.ai.mask_conversation_titles', true)) {
            return;
        }

        $this->app->bind($titleAgent, 'Ladumor\\Veil\\Ai\\MaskedConversationTitleAgent');
    }

    public function packageBooted(): void
    {
        $this->callAfterResolving(ValidationFactory::class, static function (ValidationFactory $validator): void {
            $validator->extend(
                'veil',
                static fn (string $attribute, mixed $value, array $parameters): bool => (new VeilRule((string) ($parameters[0] ?? '')))->passes($value),
                VeilRule::MESSAGE,
            );

            $validator->replacer('veil', static function (string $message, string $attribute, string $rule, array $parameters, Validator $validator): string {
                $label = (new VeilRule((string) ($parameters[0] ?? '')))->label();

                // No "validation.veil" line in the app's own lang files: use Veil's translated message.
                if ($message === VeilRule::MESSAGE) {
                    $translated = Lang::get(VeilRule::MESSAGE, ['attribute' => $validator->getDisplayableAttribute($attribute), 'type' => $label]);

                    return is_string($translated) ? $translated : $message;
                }

                return str_replace(':type', $label, $message);
            });
        });
    }
}
