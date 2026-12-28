<?php

namespace GeneralPurposeIO\Core\Console;

use Composer\InstalledVersions;
use GeneralPurposeIO\Core\Extensions\ExtensionsFlow;
use GeneralPurposeIO\Core\Extensions\ScrapyardExtension;
use GeneralPurposeIO\Core\Host;
use GeneralPurposeIO\Core\Setup\Adapter;
use GeneralPurposeIO\Core\Setup\GpioDefaults;
use Symfony\Component\Console\Attribute\AsCommand;
use Voyager\Console\Command;
use Voyager\Workflows\SharedBag;

use function Laravel\Prompts\note;
use function Laravel\Prompts\select;

/**
 * Sets an application up for ScrapyardIO through one adapter: config/gpio.php published with that adapter's driver
 * as the default of every protocol it serves, and the PHP extensions the adapter's package requires installed for
 * the PHP binary running the command, by the route scrapyard:ext takes. The adapter's package itself is a
 * `composer require`, which Composer refuses until those extensions load; the command names it at the end.
 */
#[AsCommand(name: 'scrapyard-io:install')]
class ScrapyardInstallCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected ?string $signature = 'scrapyard-io:install
        {--driver= : The adapter the application drives its hardware through: native (microscrap/scrapyard-linux) or ftdi (microscrap/scrapyard-ftdi). Omit it to be asked}
        {--via= : How to install the extensions the adapter needs: installer (clone it and run its installer), pie, or packages (apt or Homebrew). Omit it to be asked}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected string $description = 'Set an application up for ScrapyardIO: config/gpio.php on an adapter\'s driver, and the PHP extensions that adapter needs';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $host = new Host;
        $interactive = $this->input->isInteractive() && defined('STDIN') && stream_isatty(STDIN);
        $adapter = $this->adapter($host, $interactive);

        if (is_string($adapter)) {
            $this->components->error($adapter);

            return self::FAILURE;
        }

        if (! $this->writeDefaults($host, $adapter)) {
            return self::FAILURE;
        }

        $shared = new SharedBag;
        $shared->interactive = $interactive;
        $shared->wanted = array_map(fn (ScrapyardExtension $extension): string => $extension->value, $adapter->extensions());
        $shared->via = $this->option('via');
        $shared->output = fn (string $type, string $buffer) => $this->output->write($buffer);

        new ExtensionsFlow($host)->run($shared);

        $ready = true;

        if (isset($shared->extension_results)) {
            foreach ($shared->extension_results as $extension => $outcome) {
                $this->components->twoColumnDetail($extension, $outcome);
                $ready = $ready && $outcome === 'installed';
            }
        } elseif (str_starts_with($shared->extensions_note, 'Nothing to install')) {
            $this->components->info($shared->extensions_note);
        } else {
            $this->components->error($shared->extensions_note);
            $ready = false;
        }

        if (! $ready) {
            $this->components->warn("The {$adapter->value} driver is the default, and its extensions are not all loaded: {$adapter->package()} cannot be required until they are. Run scrapyard:ext for the ones left.");

            return self::FAILURE;
        }

        $this->components->info(InstalledVersions::isInstalled($adapter->package())
            ? "ScrapyardIO is set up on the {$adapter->value} driver of {$adapter->package()}."
            : "ScrapyardIO is set up on the {$adapter->value} driver. Its package is one command away: composer require {$adapter->package()}");

        return self::SUCCESS;
    }

    /**
     * The adapter --driver names, or the one picked from the list; a string when there is none to go on with, the
     * reason.
     */
    protected function adapter(Host $host, bool $interactive): Adapter|string
    {
        $os = $host->osFamily();
        $named = $this->option('driver');

        if (! is_null($named)) {
            $adapter = Adapter::tryFrom(strtolower($named));

            if (is_null($adapter)) {
                return "Unknown driver [{$named}]. Choose one of: ".Adapter::names().'.';
            }

            $reason = $adapter->unsupportedOn($os);

            return is_null($reason) ? $adapter : "The {$adapter->value} driver cannot be had here: {$adapter->package()} is {$reason}.";
        }

        $options = [];
        $unavailable = [];
        foreach (Adapter::cases() as $adapter) {
            $reason = $adapter->unsupportedOn($os);

            if (is_null($reason)) {
                $options[$adapter->value] = "{$adapter->value} — {$adapter->description()} ({$adapter->package()})";
            } else {
                $unavailable[] = "{$adapter->value} ({$reason})";
            }
        }

        if ($options === []) {
            return 'No adapter can be had here: '.implode(', ', $unavailable).'.';
        }

        if (! $interactive) {
            return 'Name the driver with --driver on a non-interactive run: '.implode(', ', array_keys($options)).'.';
        }

        if ($unavailable !== []) {
            note('Not available here: '.implode(', ', $unavailable).'.');
        }

        return Adapter::from((string) select(label: 'Which adapter drives the hardware?', options: $options));
    }

    /**
     * Publishes config/gpio.php when the application has none, then puts the adapter's driver in as the default
     * of each protocol it serves.
     */
    protected function writeDefaults(Host $host, Adapter $adapter): bool
    {
        $path = $this->venusian->configPath('gpio.php');

        if (! $host->exists($path) && $this->call('vendor:publish', ['--tag' => 'gpio-config']) !== self::SUCCESS) {
            $this->components->error('config/gpio.php could not be published.');

            return false;
        }

        $defaults = GpioDefaults::apply((string) file_get_contents($path), $adapter);

        if ($defaults['set'] !== [] && ! $host->write($path, $defaults['code'])) {
            $this->components->error('config/gpio.php could not be written.');

            return false;
        }

        if ($defaults['set'] !== []) {
            $this->components->task("Setting [{$adapter->value}] as the default driver of ".implode(', ', $defaults['set']).' in [config/gpio.php]');
        }

        if ($defaults['missing'] !== []) {
            $this->components->warn('config/gpio.php has no default to set for '.implode(', ', $defaults['missing']).': name the driver there yourself.');
        }

        return true;
    }
}
