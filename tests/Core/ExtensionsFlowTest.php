<?php

use GeneralPurposeIO\Core\Extensions\ExtensionsFlow;
use GeneralPurposeIO\Core\Extensions\PackageSource;
use GeneralPurposeIO\Core\Extensions\ScrapyardExtension;
use Laravel\Prompts\Key;
use Laravel\Prompts\Prompt;
use ScrapyardIO\Tests\Fixtures\DescribedHost;
use Voyager\Workflows\SharedBag;

/*
 * The scrapyard:ext interview over a described machine. DescribedHost says what is there, the Process factory's fake
 * answers each command, Prompt::fake() presses keys. No PIE, no git, no package manager, no network.
 */

const SY_PHP = '/opt/php/bin/php';
const SY_PIE = '/usr/local/bin/pie';
const SY_PHP_CONFIG = '/opt/php/bin/php-config';
const SY_GIT = '/usr/bin/git';
const SY_BREW = '/opt/homebrew/bin/brew';
const SY_APT = '/usr/bin/apt-get';
const SY_SERIES = 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION, PHP_ZTS ? "-zts" : "";';

/** A machine with PIE on PATH, a php-config beside the binary that builds for it, and PHP 8.4. */
function extHost(array $args = []): DescribedHost
{
    $rules = [
        ...($args['rules'] ?? []),
        ['PHP_MAJOR_VERSION', 0, '8.4'],
        ["echo phpversion('", 0, '0.12.0'],
        ['--version', 0, '🥧 PHP Installer for Extensions (PIE) 1.5.1'],
        [SY_PHP_CONFIG.' --php-binary', 0, SY_PHP],
        ['--php-binary', 127, ''],
    ];

    return new DescribedHost(...[...['executables' => ['pie' => SY_PIE]], ...$args, 'rules' => $rules]);
}

/** A Mac whose PHP is Homebrew's php@8.4, or php@8.4-zts with $zts. */
function brewHost(bool $zts = false, array $args = []): DescribedHost
{
    $formula = $zts ? 'php@8.4-zts' : 'php@8.4';

    return extHost([
        'os' => 'Darwin',
        'php' => "/opt/homebrew/opt/{$formula}/bin/php",
        'executables' => ['brew' => SY_BREW],
        'links' => ["/opt/homebrew/opt/{$formula}/bin/php" => "/opt/homebrew/Cellar/{$formula}/8.4.29/bin/php"],
        ...$args,
        'rules' => [
            ...($args['rules'] ?? []),
            [SY_BREW.' --prefix', 0, '/opt/homebrew'],
            ['PHP_MAJOR_VERSION', 0, $zts ? '8.4-zts' : '8.4'],
        ],
    ]);
}

/** An Ubuntu 24.04 machine whose PHP is apt's php8.4, run as a user who needs sudo. */
function aptHost(array $args = []): DescribedHost
{
    return extHost([
        'php' => '/usr/bin/php8.4',
        'executables' => ['apt-get' => SY_APT],
        ...$args,
        'rules' => [
            ...($args['rules'] ?? []),
            ['/etc/os-release', 0, 'noble'],
            ['dpkg -S', 0, 'php8.4-cli: /usr/bin/php8.4'],
            ['id -u', 0, '1000'],
        ],
    ]);
}

/** @param  list<string>  $keys */
function extInterview(DescribedHost $host, array $keys = [], ?string $only = null, bool $interactive = true, ?string $via = null): SharedBag
{
    Prompt::fake($keys);

    $shared = new SharedBag;
    $shared->interactive = $interactive;
    $shared->only = $only;
    $shared->via = $via;
    $shared->output = null;

    new ExtensionsFlow($host)->run($shared);

    return $shared;
}

it('finds a case by the name PHP loads it under', function () {
    expect(ScrapyardExtension::named('posi'))->toBe(ScrapyardExtension::POSI)
        ->and(ScrapyardExtension::named('GPIOD'))->toBe(ScrapyardExtension::GPIOD)
        ->and(ScrapyardExtension::named('ftdi'))->toBe(ScrapyardExtension::FTDI)
        ->and(ScrapyardExtension::named('gd'))->toBeNull();
});

it('offers posi and ftdi on a Mac, naming the three Linux-only extensions', function () {
    $shared = extInterview(extHost(['os' => 'Darwin']), [Key::ENTER], via: 'pie');

    expect(Prompt::strippedContent())->toContain('Not installable here: gpiod (Linux only), chardev (Linux only), drm (Linux only).')
        ->and($shared->extension_results)->toBe(['posi' => 'installed', 'ftdi' => 'installed']);
});

it('offers all five on Linux', function () {
    $shared = extInterview(extHost(), [Key::ENTER], via: 'pie');

    expect($shared->extension_results)->toBe(['posi' => 'installed', 'gpiod' => 'installed', 'chardev' => 'installed', 'drm' => 'installed', 'ftdi' => 'installed'])
        ->and(Prompt::strippedContent())->not->toContain('Not installable here');
});

it('installs both extensions through PIE run by this PHP, each checked', function () {
    $host = extHost(['os' => 'Darwin']);

    $shared = extInterview($host, [Key::ENTER], via: 'pie');

    expect($host->commands)->toBe([
        [SY_PHP, '-r', SY_SERIES],
        [SY_PHP_CONFIG, '--php-binary'],
        [SY_PHP, SY_PIE, '--version'],
        [SY_PHP, SY_PIE, 'install', 'php-io-extensions/posi:^0.12', '--with-php-config='.SY_PHP_CONFIG],
        [SY_PHP, '-r', "echo phpversion('posi');"],
        [SY_PHP, SY_PIE, 'install', 'php-io-extensions/ftdi:^0.12', '--with-php-config='.SY_PHP_CONFIG],
        [SY_PHP, '-r', "echo phpversion('ftdi');"],
    ])
        ->and($shared->extension_results)->toBe(['posi' => 'installed', 'ftdi' => 'installed']);
});

it('asks for the route, naming the ones this machine cannot take', function () {
    $host = extHost(['os' => 'Darwin']);

    // Enter keeps both extensions, then takes the first route offered: PIE, since git and Homebrew are missing.
    $shared = extInterview($host, [Key::ENTER, Key::ENTER]);

    expect(Prompt::strippedContent())->toContain('Not available here: clone and installer (needs git), Homebrew (needs Homebrew).')
        ->and(Prompt::strippedContent())->toContain('Install them with')
        ->and($shared->install_route)->toBe('pie')
        ->and($shared->extension_results)->toBe(['posi' => 'installed', 'ftdi' => 'installed']);
});

it('offers every route when the machine can take them all', function () {
    $host = brewHost(args: ['executables' => ['brew' => SY_BREW, 'git' => SY_GIT, 'pie' => SY_PIE]]);

    // Down twice from clone and installer: Homebrew.
    $shared = extInterview($host, [Key::ENTER, Key::DOWN, Key::DOWN, Key::ENTER]);

    expect(Prompt::strippedContent())->toContain('clone and installer — clones each extension')
        ->and(Prompt::strippedContent())->toContain('PIE — builds each extension from Packagist')
        ->and(Prompt::strippedContent())->toContain('Homebrew — installs ready-built bottles')
        ->and(Prompt::strippedContent())->not->toContain('Not available here')
        ->and($shared->install_route)->toBe('packages');
});

it('ends when the route cannot be had', function (?string $via, bool $interactive, string $note) {
    $host = extHost(['os' => 'Darwin']);

    $shared = extInterview($host, only: 'posi', interactive: $interactive, via: $via);

    expect($shared->extensions_note)->toBe($note)
        ->and($host->commands)->toBe([[SY_PHP, '-r', SY_SERIES]]);
})->with([
    'not named on a non-interactive run' => [null, false, 'Name the route with --via on a non-interactive run: installer, pie, packages.'],
    'unknown' => ['conda', true, 'Unknown route [conda]. Choose one of: installer, pie, packages.'],
    'no git' => ['installer', true, 'Cannot install with clone and installer: needs git.'],
    'no Homebrew' => ['packages', true, 'Cannot install with Homebrew: needs Homebrew.'],
]);

it('clones each extension at its newest v0.12 tag and runs its installer for this PHP', function () {
    $host = extHost([
        'os' => 'Darwin',
        'executables' => ['git' => SY_GIT],
        'files' => ['/tmp/scrapyard-ext-1/posi/install-macos.sh', '/tmp/scrapyard-ext-2/ftdi/install-macos.sh'],
        'rules' => [['ls-remote', 0, "aaa\trefs/tags/v0.12.0\nbbb\trefs/tags/v0.12.1"]],
    ]);

    $shared = extInterview($host, [Key::ENTER], via: 'installer');

    expect($host->commands)->toBe([
        [SY_PHP, '-r', SY_SERIES],
        [SY_GIT, 'ls-remote', '--tags', '--refs', 'https://github.com/php-io-extensions/posi.git', 'v0.12.*'],
        [SY_GIT, 'clone', '--quiet', '--depth', '1', '--branch', 'v0.12.1', 'https://github.com/php-io-extensions/posi.git', '/tmp/scrapyard-ext-1/posi'],
        ['bash', '/tmp/scrapyard-ext-1/posi/install-macos.sh', SY_PHP],
        [SY_PHP, '-r', "echo phpversion('posi');"],
        [SY_GIT, 'ls-remote', '--tags', '--refs', 'https://github.com/php-io-extensions/ftdi.git', 'v0.12.*'],
        [SY_GIT, 'clone', '--quiet', '--depth', '1', '--branch', 'v0.12.1', 'https://github.com/php-io-extensions/ftdi.git', '/tmp/scrapyard-ext-2/ftdi'],
        ['bash', '/tmp/scrapyard-ext-2/ftdi/install-macos.sh', SY_PHP],
        [SY_PHP, '-r', "echo phpversion('ftdi');"],
    ])
        ->and($host->removed)->toBe(['/tmp/scrapyard-ext-1', '/tmp/scrapyard-ext-2'])
        ->and($shared->extension_results)->toBe(['posi' => 'installed', 'ftdi' => 'installed']);
});

it('runs the Debian installer on Linux', function () {
    $host = extHost([
        'executables' => ['git' => SY_GIT],
        'files' => ['/tmp/scrapyard-ext-1/gpiod/install-debian-trixie.sh'],
        'rules' => [['ls-remote', 0, "aaa\trefs/tags/v0.12.0"]],
    ]);

    $shared = extInterview($host, only: 'gpiod', interactive: false, via: 'installer');

    expect($host->commands)->toContain(['bash', '/tmp/scrapyard-ext-1/gpiod/install-debian-trixie.sh', SY_PHP])
        ->and($shared->extension_results)->toBe(['gpiod' => 'installed']);
});

it('reports what stopped the clone and installer route, and still cleans up', function (array $args, string $outcome) {
    $host = extHost([
        'os' => 'Darwin',
        'executables' => ['git' => SY_GIT],
        'files' => ['/tmp/scrapyard-ext-1/posi/install-macos.sh'],
        ...$args,
        'rules' => [...($args['rules'] ?? []), ['ls-remote', 0, "aaa\trefs/tags/v0.12.0"]],
    ]);

    expect(extInterview($host, only: 'posi', via: 'installer')->extension_results)->toBe(['posi' => $outcome]);
})->with([
    'no release on the line' => [['rules' => [['ls-remote', 0, "aaa\trefs/tags/v0.11.1"]]], 'failed (no v0.12.* release of php-io-extensions/posi)'],
    'the clone fails' => [['rules' => [[' clone ', 128, '']]], 'failed (git clone exit code 128)'],
    'the tag has no installer' => [['files' => []], 'failed (v0.12.0 has no install-macos.sh)'],
    'the installer fails' => [['rules' => [['install-macos.sh', 1, '']]], 'failed (installer exit code 1)'],
    'this PHP does not load it' => [['rules' => [["phpversion('posi')", 0, '']]], 'installed by the installer, but '.SY_PHP.' does not load it'],
]);

it('installs the Homebrew bottles for the running PHP in one brew install', function () {
    $host = brewHost();

    $shared = extInterview($host, [Key::ENTER], via: 'packages');

    expect($host->commands)->toContain([SY_BREW, 'install', 'php-io-extensions/tap/php8.4-posi', 'php-io-extensions/tap/php8.4-ftdi'])
        ->and($host->commands)->not->toContain([SY_BREW, 'trust', '--formula', 'shivammathur/php/php@8.4'])
        ->and($shared->extension_results)->toBe(['posi' => 'installed', 'ftdi' => 'installed']);
});

it('trusts the thread-safe PHP formula before installing its bottles', function () {
    $host = brewHost(zts: true);

    $shared = extInterview($host, only: 'ftdi', via: 'packages');

    $trust = array_search([SY_BREW, 'trust', '--formula', 'shivammathur/php/php@8.4-zts'], $host->commands, true);
    $install = array_search([SY_BREW, 'install', 'php-io-extensions/tap/php8.4-zts-ftdi'], $host->commands, true);

    expect($trust)->toBeInt()
        ->and($install)->toBeGreaterThan($trust)
        ->and($shared->extension_results)->toBe(['ftdi' => 'installed']);
});

it('refuses Homebrew for a PHP Homebrew did not install, or a series the tap lacks', function (array $args, string $note) {
    $host = brewHost(args: $args);

    expect(extInterview($host, only: 'posi', via: 'packages')->extensions_note)->toBe($note);
})->with([
    'not a Homebrew PHP' => [['php' => SY_PHP, 'links' => []], 'Cannot install with Homebrew: '.SY_PHP.' is not a Homebrew PHP.'],
    'PHP 8.3' => [['rules' => [['PHP_MAJOR_VERSION', 0, '8.3']]], 'Cannot install with Homebrew: no packages for PHP 8.3.'],
]);

it('reports a failed brew install for every extension in it', function () {
    $host = brewHost(args: ['rules' => [[SY_BREW.' install', 1, '']]]);

    expect(extInterview($host, [Key::ENTER], via: 'packages')->extension_results)
        ->toBe(['posi' => 'failed (brew install exit code 1)', 'ftdi' => 'failed (brew install exit code 1)']);
});

it('adds the apt repository the way its README does, then installs the packages with sudo', function () {
    $host = aptHost();

    $shared = extInterview($host, only: 'gpiod', via: 'packages');

    expect($host->commands)->toBe([
        ['/usr/bin/php8.4', '-r', SY_SERIES],
        ['sh', '-c', '. /etc/os-release && echo "$VERSION_CODENAME"'],
        ['dpkg', '-S', '/usr/bin/php8.4'],
        ['id', '-u'],
        ['sudo', 'install', '-d', '-m', '0755', '/etc/apt/keyrings'],
        ['sudo', 'curl', '-fsSL', '-o', '/etc/apt/keyrings/php-io-extensions.gpg', 'https://php-io-extensions.github.io/apt/key.gpg'],
        ['sudo', 'install', '-m', '0644', '/tmp/scrapyard-ext-1/php-io-extensions.list', '/etc/apt/sources.list.d/php-io-extensions.list'],
        ['sudo', SY_APT, 'update'],
        ['sudo', SY_APT, 'install', '-y', 'php8.4-gpiod'],
        ['/usr/bin/php8.4', '-r', "echo phpversion('gpiod');"],
    ])
        ->and($host->written)->toBe(['/tmp/scrapyard-ext-1/php-io-extensions.list' => PackageSource::aptLine('noble')])
        ->and(PackageSource::aptLine('noble'))->toBe("deb [signed-by=/etc/apt/keyrings/php-io-extensions.gpg] https://php-io-extensions.github.io/apt noble main\n")
        ->and($host->removed)->toBe(['/tmp/scrapyard-ext-1'])
        ->and($shared->extension_results)->toBe(['gpiod' => 'installed']);
});

it('installs the thread-safe packages as root on a machine that has the repository', function () {
    $host = aptHost([
        'php' => '/opt/php8.4-zts/bin/php',
        'files' => ['/etc/apt/sources.list.d/php-io-extensions.list'],
        'rules' => [['PHP_MAJOR_VERSION', 0, '8.4-zts'], ['id -u', 0, "0\n"]],
    ]);

    $shared = extInterview($host, [Key::ENTER], via: 'packages');

    expect($host->commands)->toContain([SY_APT, 'update'])
        ->and($host->commands)->toContain([SY_APT, 'install', '-y', 'php8.4-zts-posi', 'php8.4-zts-gpiod', 'php8.4-zts-chardev', 'php8.4-zts-drm', 'php8.4-zts-ftdi'])
        ->and($host->written)->toBe([])
        ->and($shared->extension_results)->toBe(['posi' => 'installed', 'gpiod' => 'installed', 'chardev' => 'installed', 'drm' => 'installed', 'ftdi' => 'installed']);
});

it('refuses apt where the repository cannot serve this PHP', function (array $args, string $note) {
    expect(extInterview(aptHost($args), only: 'posi', via: 'packages')->extensions_note)->toBe($note);
})->with([
    'no apt' => [['executables' => []], 'Cannot install with apt: needs apt.'],
    'a release it does not publish for' => [['rules' => [['/etc/os-release', 0, 'bookworm']]], 'Cannot install with apt: the apt repository publishes for trixie, noble, resolute only.'],
    'a PHP apt did not install' => [['rules' => [['dpkg -S', 1, '']]], 'Cannot install with apt: /usr/bin/php8.4 is not a PHP apt installed.'],
    'PHP 8.3' => [['rules' => [['PHP_MAJOR_VERSION', 0, '8.3']]], 'Cannot install with apt: no packages for PHP 8.3.'],
]);

it('stops at the step that failed while adding the apt repository', function () {
    $host = aptHost(['rules' => [['curl -fsSL', 22, '']]]);

    expect(extInterview($host, only: 'posi', via: 'packages')->extension_results)
        ->toBe(['posi' => 'failed (adding the apt repository: curl -fsSL exit code 22)'])
        ->and($host->commands)->not->toContain(['sudo', SY_APT, 'update']);
});

it('installs the one named extension without showing the list', function () {
    $host = extHost();

    $shared = extInterview($host, only: 'ftdi', interactive: false, via: 'pie');

    expect($shared->extension_results)->toBe(['ftdi' => 'installed'])
        ->and($host->commands)->not->toContain([SY_PHP, SY_PIE, 'install', 'php-io-extensions/posi:^0.12', '--with-php-config='.SY_PHP_CONFIG])
        ->and(Prompt::strippedContent())->not->toContain('Extensions to install');
});

it('ends with the reason when the named extension cannot be installed', function (string $os, string $only, array $loaded, string $note) {
    $host = extHost(['os' => $os, 'loaded' => $loaded]);

    $shared = extInterview($host, only: $only, via: 'pie');

    expect($shared->extensions_note)->toBe($note)
        ->and($host->commands)->toBe([]);
})->with([
    'Windows' => ['Windows', 'posi', [], 'Nothing to install: posi (not on Windows).'],
    'Linux only' => ['Darwin', 'drm', [], 'Nothing to install: drm (Linux only).'],
    'already loaded' => ['Linux', 'ftdi', ['ftdi'], 'Nothing to install: ftdi (installed).'],
    'not a scrapyard extension' => ['Linux', 'epoll', [], 'Unknown extension [epoll]. Choose one of: posi, gpiod, chardev, drm, ftdi.'],
]);

it('ends when everything this machine can have is loaded, or on Windows', function (string $os, array $loaded, string $note) {
    $host = extHost(['os' => $os, 'loaded' => $loaded]);

    expect(extInterview($host)->extensions_note)->toBe($note)
        ->and($host->commands)->toBe([]);
})->with([
    'both loaded on a Mac' => ['Darwin', ['posi', 'ftdi'], 'Nothing to install: posi (installed), gpiod (Linux only), chardev (Linux only), drm (Linux only), ftdi (installed).'],
    'Windows' => ['Windows', [], 'Nothing to install: posi (not on Windows), gpiod (not on Windows), chardev (not on Windows), drm (not on Windows), ftdi (not on Windows).'],
]);

it('asks for a name on a non-interactive run with none', function () {
    expect(extInterview(extHost(), interactive: false, via: 'pie')->extensions_note)
        ->toBe('Name the extension to install on a non-interactive run: posi, gpiod, chardev, drm, ftdi.');
});

it('ends when nothing is selected', function () {
    $host = extHost();

    // Ctrl+A toggles every row off, Enter confirms the empty selection.
    $shared = extInterview($host, [Key::CTRL_A, Key::ENTER], via: 'pie');

    expect($shared->extensions_note)->toBe('None selected.')
        ->and($host->commands)->toBe([]);
});

it('offers to download PIE, has it verify itself, and installs with it', function () {
    $host = extHost(['executables' => []]);

    $shared = extInterview($host, ['y', Key::ENTER], only: 'posi', via: 'pie');

    expect($host->downloads)->toBe([['https://github.com/php/pie/releases/latest/download/pie.phar', '/home/dev/.local/bin/pie']])
        ->and($host->commands)->toContain([SY_PHP, '/home/dev/.local/bin/pie', 'self-verify'])
        ->and($host->commands)->toContain([SY_PHP, '/home/dev/.local/bin/pie', 'install', 'php-io-extensions/posi:^0.12', '--with-php-config='.SY_PHP_CONFIG])
        ->and($shared->extension_results)->toBe(['posi' => 'installed']);
});

it('ends without PIE when it cannot be had', function (array $args, array $keys, bool $interactive, string $note) {
    $host = extHost([...['executables' => []], ...$args]);

    $shared = extInterview($host, $keys, only: 'posi', interactive: $interactive, via: 'pie');

    expect($shared->extensions_note)->toBe($note);
})->with([
    'non-interactive' => [[], [], false, 'PIE is not installed. Run this command interactively to install it.'],
    'declined' => [[], ['n', Key::ENTER], true, 'PIE is not installed, and you declined to install it.'],
    'no home directory' => [['home' => null], [], true, 'PIE is not installed, and there is no home directory to install it into.'],
    'download fails' => [['downloads_arrive' => false], ['y', Key::ENTER], true, 'PIE could not be downloaded from https://github.com/php/pie/releases/latest/download/pie.phar.'],
    'fails its own verification' => [['rules' => [['self-verify', 1, '']]], ['y', Key::ENTER], true, 'The downloaded PIE failed its own verification and was removed.'],
]);

it('does not count a PIE this PHP cannot run', function () {
    $host = extHost(['rules' => [[SY_PIE.' --version', 255, '']]]);

    expect(extInterview($host, only: 'posi', interactive: false, via: 'pie')->extensions_note)
        ->toBe('PIE is not installed. Run this command interactively to install it.');
});

it('ends when the only php-config builds for another PHP', function () {
    $host = extHost([
        'executables' => ['pie' => SY_PIE, 'php-config' => '/usr/local/bin/php-config'],
        'rules' => [[SY_PHP_CONFIG.' --php-binary', 127, ''], ['/usr/local/bin/php-config --php-binary', 0, '/usr/local/bin/php']],
    ]);

    expect(extInterview($host, only: 'posi', via: 'pie')->extensions_note)
        ->toBe('The php-config on this machine builds for /usr/local/bin/php, not for '.SY_PHP.'. Install the development files for '.SY_PHP.' first.');
});

it('leaves the php-config to PIE when the machine has none', function () {
    $host = extHost(['rules' => [[SY_PHP_CONFIG.' --php-binary', 127, '']]]);

    $shared = extInterview($host, only: 'ftdi', via: 'pie');

    expect($shared->php_config)->toBeNull()
        ->and($host->commands)->toContain([SY_PHP, SY_PIE, 'install', 'php-io-extensions/ftdi:^0.12'])
        ->and($shared->extension_results)->toBe(['ftdi' => 'installed']);
});

it('reports a failed build and still installs the next extension', function () {
    $host = extHost(['os' => 'Darwin', 'rules' => [['install php-io-extensions/posi', 2, '']]]);

    $shared = extInterview($host, [Key::ENTER], via: 'pie');

    expect($shared->extension_results)->toBe(['posi' => 'failed (PIE exit code 2)', 'ftdi' => 'installed'])
        ->and($host->commands)->not->toContain([SY_PHP, '-r', "echo phpversion('posi');"]);
});

it('reports an extension PIE installed that this PHP still does not load, or loads off the ^0.12 line', function (string $loaded, string $outcome) {
    $host = extHost(['rules' => [["phpversion('ftdi')", 0, $loaded]]]);

    expect(extInterview($host, only: 'ftdi', via: 'pie')->extension_results)->toBe(['ftdi' => $outcome]);
})->with([
    'not loaded' => ['', 'installed by PIE, but '.SY_PHP.' does not load it'],
    'old version' => ['0.9.0', 'installed by PIE, but '.SY_PHP.' loads 0.9.0'],
]);

it('offers an extension loaded off the ^0.12 line as a replacement', function () {
    $host = extHost(['os' => 'Darwin', 'loaded' => ['posi'], 'versions' => ['ftdi' => '0.11.1']]);

    $shared = extInterview($host, [Key::ENTER], via: 'pie');

    expect(Prompt::strippedContent())->toContain('ftdi (0.11.1 loaded, replaced by ^0.12) — FTDI USB')
        ->and($shared->extension_results)->toBe(['ftdi' => 'installed']);
});

it('installs a named extension loaded off the ^0.12 line', function () {
    $host = extHost(['versions' => ['posi' => '0.11.1']]);

    expect(extInterview($host, only: 'posi', interactive: false, via: 'pie')->extension_results)->toBe(['posi' => 'installed']);
});

it('takes only the ^0.12 line', function (string $version, bool $accepted) {
    expect(ScrapyardExtension::accepts($version))->toBe($accepted);
})->with([
    ['0.12.0', true], ['0.12.7', true], ['0.11.7', false], ['0.9.0', false], ['0.13.0', false], ['1.0.0', false],
]);
