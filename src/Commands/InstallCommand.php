<?php

declare(strict_types=1);

namespace Ladumor\Veil\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Throwable;

/**
 * Publish config/veil.php, then ask once whether to star Veil on GitHub.
 *
 *   php artisan veil:install
 *   php artisan veil:install --force     overwrite an existing config/veil.php
 *
 * The question defaults to "no" and is skipped when the command runs without a terminal
 * (CI, --no-interaction). On "yes", the star is given with the GitHub CLI (gh) when it is
 * installed and logged in; otherwise the repository opens in the browser.
 */
final class InstallCommand extends Command
{
    public const REPOSITORY = 'shailesh-ladumor/laravel-veil';

    public const REPOSITORY_URL = 'https://github.com/'.self::REPOSITORY;

    protected $signature = 'veil:install
        {--force : Overwrite config/veil.php if it already exists}';

    protected $description = 'Publish the Veil config file and get started';

    public function handle(): int
    {
        $this->publishConfig();

        $starred = $this->input->isInteractive() && $this->askToStar();

        $this->newLine();
        $this->components->info('Veil is installed.');
        $this->line('  Next: pick your countries in <comment>config/veil.php</comment>, then try');
        $this->line('  <comment>php artisan veil:scan "My PAN is ABCPE1234F and email is a@b.com"</comment>');
        $this->line('  Docs: '.self::REPOSITORY_URL.'#documentation');

        if (! $starred) {
            $this->newLine();
            $this->line('  If Veil helps you, a star on GitHub means a lot: '.self::REPOSITORY_URL);
        }

        return self::SUCCESS;
    }

    private function publishConfig(): void
    {
        $exists = file_exists(config_path('veil.php'));

        if ($exists && ! (bool) $this->option('force')) {
            $this->components->info('config/veil.php already exists; kept it. Use --force to overwrite it.');

            return;
        }

        $this->callSilently('vendor:publish', ['--tag' => 'veil-config', '--force' => true]);

        $this->components->info($exists ? 'Replaced config/veil.php.' : 'Published config/veil.php.');
    }

    /**
     * @return bool whether the star was given (true) or the user said no / it had to go to the browser
     */
    private function askToStar(): bool
    {
        $gh = $this->ghIsReady();

        $question = $gh
            ? 'Would you like to star Veil on GitHub? It is given right away with your GitHub CLI (gh) login.'
            : 'Would you like to star Veil on GitHub? It opens in your browser.';

        if (! $this->confirm($question, false)) {
            return false;
        }

        if ($gh && $this->starWithGh()) {
            $this->components->info('Starred '.self::REPOSITORY.' on GitHub. Thank you!');

            return true;
        }

        $this->openInBrowser();
        $this->components->info('Click "Star" at the top right of the page. Thank you!');

        return false;
    }

    private function ghIsReady(): bool
    {
        try {
            return Process::timeout(10)->run(['gh', 'auth', 'status', '--hostname', 'github.com'])->successful();
        } catch (Throwable) {
            return false; // gh is not installed
        }
    }

    private function starWithGh(): bool
    {
        try {
            return Process::timeout(15)
                ->run(['gh', 'api', '--method', 'PUT', '/user/starred/'.self::REPOSITORY, '--silent'])
                ->successful();
        } catch (Throwable) {
            return false;
        }
    }

    private function openInBrowser(): void
    {
        $command = match (PHP_OS_FAMILY) {
            'Darwin' => ['open', self::REPOSITORY_URL],
            'Windows' => ['cmd', '/c', 'start', '', self::REPOSITORY_URL],
            default => ['xdg-open', self::REPOSITORY_URL],
        };

        try {
            Process::timeout(10)->run($command);
        } catch (Throwable) {
            // No browser here (Docker, Sail, SSH): the link below is enough.
        }

        $this->line('  '.self::REPOSITORY_URL);
    }
}
