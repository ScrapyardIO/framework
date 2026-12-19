<?php

namespace GeneralPurposeIO\Core\Console;

use GeneralPurposeIO\Core\Extensions\ExtensionsFlow;
use Symfony\Component\Console\Attribute\AsCommand;
use Voyager\Console\Command;
use Voyager\Workflows\SharedBag;

#[AsCommand(name: 'scrapyard:ext')]
class ExtensionInstallCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected ?string $signature = 'scrapyard:ext
        {ext? : The extension to install: posi, gpiod, chardev, drm or ftdi. Omit it to choose from the list}
        {--via= : How to install: installer (clone it and run its installer), pie, or packages (apt or Homebrew). Omit it to be asked}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected string $description = 'Install the ScrapyardIO PHP extensions this machine can have: by clone and installer, PIE, or apt or Homebrew';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $shared = new SharedBag;
        $shared->interactive = $this->input->isInteractive() && defined('STDIN') && stream_isatty(STDIN);
        $shared->only = $this->argument('ext');
        $shared->via = $this->option('via');
        $shared->output = fn (string $type, string $buffer) => $this->output->write($buffer);

        new ExtensionsFlow()->run($shared);

        if (isset($shared->extension_results)) {
            $failed = false;
            foreach ($shared->extension_results as $extension => $outcome) {
                $this->components->twoColumnDetail($extension, $outcome);
                $failed = $failed || $outcome !== 'installed';
            }

            return $failed ? self::FAILURE : self::SUCCESS;
        }

        $note = $shared->extensions_note;

        if (str_starts_with($note, 'Nothing to install') || $note === 'None selected.') {
            $this->components->info($note);

            return self::SUCCESS;
        }

        $this->components->error($note);

        return self::FAILURE;
    }
}
