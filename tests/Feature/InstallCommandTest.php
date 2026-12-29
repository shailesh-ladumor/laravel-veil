<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Ladumor\Veil\Commands\InstallCommand;

const GH_QUESTION = 'Would you like to star Veil on GitHub? It is given right away with your GitHub CLI (gh) login.';
const BROWSER_QUESTION = 'Would you like to star Veil on GitHub? It opens in your browser.';

beforeEach(function (): void {
    Process::preventStrayProcesses(); // never run gh or open a browser for real
    File::delete(config_path('veil.php'));
});

afterEach(function (): void {
    File::delete(config_path('veil.php'));
});

/** The command line of a recorded process, as one string. */
function ran(string $needle): Closure
{
    return static fn ($process): bool => str_contains(implode(' ', (array) $process->command), $needle);
}

it('publishes the config and stars the repo with gh on yes', function (): void {
    Process::fake(); // every process succeeds: gh is installed and logged in

    $this->artisan('veil:install')
        ->expectsOutputToContain('Published config/veil.php.')
        ->expectsConfirmation(GH_QUESTION, 'yes')
        ->expectsOutputToContain('Starred '.InstallCommand::REPOSITORY.' on GitHub. Thank you!')
        ->doesntExpectOutputToContain('a star on GitHub means a lot')
        ->assertSuccessful();

    expect(config_path('veil.php'))->toBeFile();

    Process::assertRan(ran('auth status'));
    Process::assertRan(ran('api --method PUT /user/starred/'.InstallCommand::REPOSITORY));
    Process::assertDidntRun(ran(InstallCommand::REPOSITORY_URL));
});

it('opens the browser when gh is missing or not logged in', function (): void {
    Process::fake(['*auth*status*' => Process::result(exitCode: 1), '*' => Process::result()]);

    $this->artisan('veil:install')
        ->expectsConfirmation(BROWSER_QUESTION, 'yes')
        ->expectsOutputToContain(InstallCommand::REPOSITORY_URL)
        ->expectsOutputToContain('Click "Star"')
        ->assertSuccessful();

    Process::assertRan(ran(InstallCommand::REPOSITORY_URL));
    Process::assertDidntRun(ran('/user/starred/'));
});

it('falls back to the browser when gh cannot give the star', function (): void {
    Process::fake(['*starred*' => Process::result(exitCode: 1), '*' => Process::result()]);

    $this->artisan('veil:install')
        ->expectsConfirmation(GH_QUESTION, 'yes')
        ->expectsOutputToContain('Click "Star"')
        ->assertSuccessful();

    Process::assertRan(ran('/user/starred/'));
    Process::assertRan(ran(InstallCommand::REPOSITORY_URL));
});

it('does nothing on no and only prints the link', function (): void {
    Process::fake();

    $this->artisan('veil:install')
        ->expectsConfirmation(GH_QUESTION, 'no')
        ->expectsOutputToContain('a star on GitHub means a lot: '.InstallCommand::REPOSITORY_URL)
        ->assertSuccessful();

    Process::assertDidntRun(ran('/user/starred/'));
    Process::assertDidntRun(ran(InstallCommand::REPOSITORY_URL));
});

it('never asks or runs anything without a terminal', function (): void {
    Process::fake();

    $this->artisan('veil:install', ['--no-interaction' => true])
        ->expectsOutputToContain('Published config/veil.php.')
        ->expectsOutputToContain('a star on GitHub means a lot')
        ->assertSuccessful();

    Process::assertNothingRan();
});

it('keeps an existing config unless --force is given', function (): void {
    Process::fake();
    File::put(config_path('veil.php'), '<?php return [];');

    $this->artisan('veil:install', ['--no-interaction' => true])
        ->expectsOutputToContain('config/veil.php already exists; kept it.')
        ->assertSuccessful();

    expect(File::get(config_path('veil.php')))->toBe('<?php return [];');

    $this->artisan('veil:install', ['--no-interaction' => true, '--force' => true])
        ->expectsOutputToContain('Replaced config/veil.php.')
        ->assertSuccessful();

    expect(File::get(config_path('veil.php')))->toContain("'countries'");
});
