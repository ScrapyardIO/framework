<?php

namespace GeneralPurposeIO\Core\Extensions\Nodes;

use Throwable;
use GeneralPurposeIO\Core\Extensions\LoadCheck;
use GeneralPurposeIO\Core\Extensions\PackageSource;
use GeneralPurposeIO\Core\Extensions\ScrapyardExtension;
use GeneralPurposeIO\Core\Host;
use Voyager\Workflows\Node;
use Voyager\Workflows\SharedBag;

/**
 * Installs the ready-built packages for the running PHP's series: from the php-io-extensions Homebrew tap on macOS,
 * from its signed apt repository on Debian and Ubuntu, which is added first when the machine does not have it. One
 * install for every selected extension, on the terminal, so sudo and the package manager can ask.
 */
class PackageInstallNode extends Node
{
    public function __construct(
        private Host $host = new Host,
    ) {
        parent::__construct();
    }

    public function prep(SharedBag $shared): mixed
    {
        return [
            'selected' => array_map(fn (string $package): ScrapyardExtension => ScrapyardExtension::from($package), $shared->extensions_selected),
            'series' => $shared->php_series,
            'manager' => $shared->package_manager,
            'output' => $shared->output ?? null,
        ];
    }

    /**
     * @return array<string, string> Extension name => outcome.
     */
    public function exec(mixed $prepRes): mixed
    {
        $darwin = $this->host->osFamily() === 'Darwin';
        $by = $darwin ? 'Homebrew' : 'apt';

        try {
            $failure = $darwin ? $this->brew($prepRes) : $this->apt($prepRes);
        } catch (Throwable $e) {
            $failure = $e->getMessage();
        }

        $results = [];
        foreach ($prepRes['selected'] as $extension) {
            $results[$extension->extension()] = is_null($failure)
                ? LoadCheck::outcome($this->host, $extension, $by)
                : "failed ({$failure})";
        }

        return $results;
    }

    public function post(SharedBag $shared, mixed $prepRes, mixed $execRes): ?string
    {
        $shared->extension_results = $execRes;

        return null;
    }

    /**
     * A thread-safe PHP's extension formula depends on that PHP's formula in shivammathur/php, and Homebrew loads a
     * dependency from a tap only once it is trusted: that one formula is trusted first, nothing else in its tap.
     *
     * @return ?string Why it failed, or null.
     */
    private function brew(array $prepRes): ?string
    {
        $brew = $prepRes['manager']['binary'];

        if (str_ends_with($prepRes['series'], '-zts')) {
            $php_formula = PackageSource::BREW_PHP_TAP->value.'/'.$prepRes['manager']['php_formula'];
            [$exit] = $this->host->run([$brew, 'trust', '--formula', $php_formula], $prepRes['output']);
            if ($exit !== 0) {
                return "brew trust {$php_formula} exit code {$exit}";
            }
        }

        $formulae = array_map(
            fn (ScrapyardExtension $extension): string => PackageSource::BREW_TAP->value.'/'.$extension->package($prepRes['series']),
            $prepRes['selected'],
        );
        [$exit] = $this->host->run([$brew, 'install', ...$formulae], $prepRes['output'], terminal: true);

        return $exit === 0 ? null : "brew install exit code {$exit}";
    }

    /**
     * @return ?string Why it failed, or null.
     */
    private function apt(array $prepRes): ?string
    {
        $apt = $prepRes['manager']['binary'];
        [, $uid] = $this->host->run(['id', '-u']);
        $sudo = $uid === '0' ? [] : ['sudo'];

        if (! $this->host->exists(PackageSource::APT_LIST->value)) {
            $failure = $this->addRepository($sudo, $prepRes['manager']['codename'], $prepRes['output']);
            if (! is_null($failure)) {
                return $failure;
            }
        }

        [$exit] = $this->host->run([...$sudo, $apt, 'update'], $prepRes['output'], terminal: true);
        if ($exit !== 0) {
            return "apt-get update exit code {$exit}";
        }

        $packages = array_map(fn (ScrapyardExtension $extension): string => $extension->package($prepRes['series']), $prepRes['selected']);
        [$exit] = $this->host->run([...$sudo, $apt, 'install', '-y', ...$packages], $prepRes['output'], terminal: true);

        return $exit === 0 ? null : "apt-get install exit code {$exit}";
    }

    /**
     * The repository's key into /etc/apt/keyrings and its line into sources.list.d, as its README sets it up.
     *
     * @param  list<string>  $sudo
     * @return ?string Why it failed, or null.
     */
    private function addRepository(array $sudo, string $codename, ?callable $output): ?string
    {
        $keyring = PackageSource::APT_KEYRING->value;
        $steps = [
            [...$sudo, 'install', '-d', '-m', '0755', dirname($keyring)],
            [...$sudo, 'curl', '-fsSL', '-o', $keyring, PackageSource::APT_KEY_URL->value],
        ];
        foreach ($steps as $command) {
            [$exit] = $this->host->run($command, $output, terminal: true);
            if ($exit !== 0) {
                return 'adding the apt repository: '.implode(' ', array_slice($command, count($sudo), 2))." exit code {$exit}";
            }
        }

        $directory = $this->host->temporaryDirectory();
        try {
            $list = $directory.'/'.basename(PackageSource::APT_LIST->value);
            if (! $this->host->write($list, PackageSource::aptLine($codename))) {
                return "adding the apt repository: {$list} could not be written";
            }
            [$exit] = $this->host->run([...$sudo, 'install', '-m', '0644', $list, PackageSource::APT_LIST->value], $output, terminal: true);
        } finally {
            $this->host->remove($directory);
        }

        return $exit === 0 ? null : "adding the apt repository: install {$list} exit code {$exit}";
    }
}
