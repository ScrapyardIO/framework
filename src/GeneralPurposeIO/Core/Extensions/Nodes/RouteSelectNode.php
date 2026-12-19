<?php

namespace GeneralPurposeIO\Core\Extensions\Nodes;

use GeneralPurposeIO\Core\Extensions\AptRelease;
use GeneralPurposeIO\Core\Extensions\InstallRoute;
use GeneralPurposeIO\Core\Host;
use Voyager\Workflows\Node;
use Voyager\Workflows\SharedBag;

use function Laravel\Prompts\note;
use function Laravel\Prompts\select;

/**
 * Works out which routes this machine can take, then asks which one to take, unless --via named it.
 *
 * Packages need the running PHP to be one that package manager installed, since the packages are built for its PHP
 * and no other: on macOS a Homebrew PHP, on Debian 13 and Ubuntu 24.04 and 26.04 an apt PHP. The repository and the
 * tap carry PHP 8.4, 8.5 and 8.6.
 */
class RouteSelectNode extends Node
{
    public function __construct(
        private Host $host = new Host,
    ) {
        parent::__construct();
    }

    public function prep(SharedBag $shared): mixed
    {
        $os = $this->host->osFamily();
        $php = $this->host->phpBinary();
        [, $series] = $this->host->run([$php, '-r', 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION, PHP_ZTS ? "-zts" : "";']);
        $git = $this->host->find('git');

        $packages = $os === 'Darwin' ? $this->homebrew($php, $series) : $this->apt($php, $series);

        return [
            'os' => $os,
            'via' => $shared->via ?? null,
            'interactive' => $shared->interactive ?? false,
            'series' => $series,
            'git' => $git,
            'packages' => $packages,
            'reasons' => [
                InstallRoute::INSTALLER->value => is_null($git) ? 'needs git' : null,
                InstallRoute::PIE->value => null,
                InstallRoute::PACKAGES->value => $packages['reason'],
            ],
        ];
    }

    /**
     * @return array{note: ?string, route: ?string}
     */
    public function exec(mixed $prepRes): mixed
    {
        $names = array_map(fn (InstallRoute $route): string => $route->value, InstallRoute::cases());

        if (! is_null($prepRes['via'])) {
            $route = InstallRoute::tryFrom(strtolower($prepRes['via']));
            if (is_null($route)) {
                return ['note' => "Unknown route [{$prepRes['via']}]. Choose one of: ".implode(', ', $names).'.', 'route' => null];
            }
            $reason = $prepRes['reasons'][$route->value];

            return is_null($reason)
                ? ['note' => null, 'route' => $route->value]
                : ['note' => "Cannot install with {$route->label($prepRes['os'])}: {$reason}.", 'route' => null];
        }

        if (! $prepRes['interactive']) {
            return ['note' => 'Name the route with --via on a non-interactive run: '.implode(', ', $names).'.', 'route' => null];
        }

        $options = [];
        $unavailable = [];
        foreach (InstallRoute::cases() as $route) {
            $reason = $prepRes['reasons'][$route->value];
            if (is_null($reason)) {
                $options[$route->value] = "{$route->label($prepRes['os'])} — {$route->description($prepRes['os'])}";
            } else {
                $unavailable[] = "{$route->label($prepRes['os'])} ({$reason})";
            }
        }

        if ($unavailable !== []) {
            note('Not available here: '.implode(', ', $unavailable).'.');
        }

        return ['note' => null, 'route' => (string) select(label: 'Install them with', options: $options)];
    }

    public function post(SharedBag $shared, mixed $prepRes, mixed $execRes): ?string
    {
        if (! is_null($execRes['note'])) {
            $shared->extensions_note = $execRes['note'];

            return null;
        }

        $shared->install_route = $execRes['route'];
        $shared->php_series = $prepRes['series'];
        $shared->git_binary = $prepRes['git'];
        $shared->package_manager = $prepRes['packages'];

        return match (InstallRoute::from($execRes['route'])) {
            InstallRoute::INSTALLER => 'run-installers',
            InstallRoute::PIE => 'find-php-config',
            InstallRoute::PACKAGES => 'install-packages',
        };
    }

    /**
     * @return array{reason: ?string, binary: ?string, php_formula: ?string, codename: ?string}
     */
    private function homebrew(string $php, string $series): array
    {
        $brew = $this->host->find('brew');
        if (is_null($brew)) {
            return $this->unavailable('needs Homebrew');
        }

        [, $prefix] = $this->host->run([$brew, '--prefix']);
        $cellar = rtrim($prefix, '/').'/Cellar/';
        $real = $this->host->realPath($php);
        if ($prefix === '' || ! str_starts_with($real, $cellar)) {
            return $this->unavailable("{$php} is not a Homebrew PHP");
        }

        $reason = $this->seriesReason($series);
        if (! is_null($reason)) {
            return $this->unavailable($reason);
        }

        return ['reason' => null, 'binary' => $brew, 'php_formula' => explode('/', substr($real, strlen($cellar)))[0], 'codename' => null];
    }

    /**
     * @return array{reason: ?string, binary: ?string, php_formula: ?string, codename: ?string}
     */
    private function apt(string $php, string $series): array
    {
        $apt = $this->host->find('apt-get');
        if (is_null($apt)) {
            return $this->unavailable('needs apt');
        }

        [, $codename] = $this->host->run(['sh', '-c', '. /etc/os-release && echo "$VERSION_CODENAME"']);
        if (is_null(AptRelease::tryFrom($codename))) {
            $releases = implode(', ', array_map(fn (AptRelease $release): string => $release->value, AptRelease::cases()));

            return $this->unavailable('the apt repository publishes for '.$releases.' only');
        }

        [$owned] = $this->host->run(['dpkg', '-S', $this->host->realPath($php)]);
        if ($owned !== 0) {
            return $this->unavailable("{$php} is not a PHP apt installed");
        }

        $reason = $this->seriesReason($series);
        if (! is_null($reason)) {
            return $this->unavailable($reason);
        }

        return ['reason' => null, 'binary' => $apt, 'php_formula' => null, 'codename' => $codename];
    }

    private function seriesReason(string $series): ?string
    {
        $base = str_replace('-zts', '', $series);

        return in_array($base, ['8.4', '8.5', '8.6'], true) ? null : "no packages for PHP {$base}";
    }

    /**
     * @return array{reason: string, binary: null, php_formula: null, codename: null}
     */
    private function unavailable(string $reason): array
    {
        return ['reason' => $reason, 'binary' => null, 'php_formula' => null, 'codename' => null];
    }
}
