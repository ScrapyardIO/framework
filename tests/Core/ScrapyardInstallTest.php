<?php

use GeneralPurposeIO\Core\Console\ScrapyardInstallCommand;
use GeneralPurposeIO\Core\Extensions\ExtensionsFlow;
use GeneralPurposeIO\Core\Extensions\ScrapyardExtension;
use GeneralPurposeIO\Core\Setup\Adapter;
use GeneralPurposeIO\Core\Setup\GpioDefaults;
use Laravel\Prompts\Prompt;
use ScrapyardIO\Tests\Fixtures\DescribedHost;
use Voyager\Workflows\SharedBag;

/*
 * scrapyard-io:install: the adapters it knows, what it writes into config/gpio.php, and the adapter's extensions
 * going through the scrapyard:ext flow as a wanted set. The machine is a DescribedHost, as in ExtensionsFlowTest.
 */

/** The flow run for an adapter's extensions on a described machine. */
function adapterInterview(DescribedHost $host, Adapter $adapter, ?string $via = 'pie', bool $interactive = false): SharedBag
{
    Prompt::fake([]);

    $shared = new SharedBag;
    $shared->interactive = $interactive;
    $shared->wanted = array_map(fn (ScrapyardExtension $extension): string => $extension->value, $adapter->extensions());
    $shared->via = $via;
    $shared->output = null;

    new ExtensionsFlow($host)->run($shared);

    return $shared;
}

/** A machine with PIE on PATH and PHP 8.4, where a load check after an install answers 0.12.0. */
function adapterHost(string $os, array $loaded = []): DescribedHost
{
    return new DescribedHost(os: $os, loaded: $loaded, executables: ['pie' => '/usr/local/bin/pie'], rules: [
        ['PHP_MAJOR_VERSION', 0, '8.4'],
        ["echo phpversion('", 0, '0.12.0'],
        ['--version', 0, '🥧 PHP Installer for Extensions (PIE) 1.5.1'],
    ]);
}

it('is named scrapyard-io:install and takes the driver and the route', function () {
    $command = new ScrapyardInstallCommand;

    expect($command->getName())->toBe('scrapyard-io:install')
        ->and($command->getDefinition()->hasOption('driver'))->toBeTrue()
        ->and($command->getDefinition()->hasOption('via'))->toBeTrue();
});

it('names each adapter\'s package, protocols and extensions', function () {
    expect(Adapter::NATIVE->package())->toBe('microscrap/scrapyard-linux')
        ->and(Adapter::FTDI->package())->toBe('microscrap/scrapyard-ftdi')
        ->and(Adapter::NATIVE->protocols())->toBe(['uart', 'i2c', 'spi', 'digital-in', 'digital-out', 'pwm'])
        ->and(Adapter::FTDI->protocols())->not->toContain('pwm')
        ->and(Adapter::NATIVE->extensions())->toBe([ScrapyardExtension::POSI, ScrapyardExtension::GPIOD, ScrapyardExtension::CHARDEV, ScrapyardExtension::DRM])
        ->and(Adapter::FTDI->extensions())->toBe([ScrapyardExtension::FTDI])
        ->and(Adapter::names())->toBe('native, ftdi');
});

it('has the native adapter on Linux only, and the ftdi one on Linux and macOS', function () {
    expect(Adapter::NATIVE->unsupportedOn('Linux'))->toBeNull()
        ->and(Adapter::NATIVE->unsupportedOn('Darwin'))->toBe('Linux only')
        ->and(Adapter::FTDI->unsupportedOn('Darwin'))->toBeNull()
        ->and(Adapter::FTDI->unsupportedOn('Linux'))->toBeNull()
        ->and(Adapter::FTDI->unsupportedOn('Windows'))->toBe('not on Windows');
});

it('sets the adapter\'s driver as the default of each protocol it serves in the published config', function () {
    $published = (string) file_get_contents(dirname(__DIR__, 2).'/config/gpio.php');

    $native = GpioDefaults::apply($published, Adapter::NATIVE);
    $config = eval('?>'.$native['code']);

    expect($native['set'])->toBe(Adapter::NATIVE->protocols())
        ->and($native['missing'])->toBe([])
        ->and(array_column($config['protocols'], 'default'))->toBe(array_fill(0, 6, 'native'))
        ->and($config['memory']['default'])->toBe('none');

    $ftdi = GpioDefaults::apply($native['code'], Adapter::FTDI);
    $config = eval('?>'.$ftdi['code']);

    expect($config['protocols']['spi']['default'])->toBe('ftdi')
        ->and($config['protocols']['digital-out']['default'])->toBe('ftdi')
        ->and($config['protocols']['pwm']['default'])->toBe('native');
});

it('names the protocols a config of another shape has no default for, and leaves it as it is', function () {
    $code = "<?php\n\nreturn ['protocols' => ['i2c' => ['default' => 'none']]];\n";
    $result = GpioDefaults::apply($code, Adapter::FTDI);

    expect($result['set'])->toBe(['i2c'])
        ->and($result['missing'])->toBe(['uart', 'spi', 'digital-in', 'digital-out'])
        ->and($result['code'])->toBe("<?php\n\nreturn ['protocols' => ['i2c' => ['default' => 'ftdi']]];\n");
});

it('installs the adapter\'s extensions that are not loaded, with no list', function () {
    $host = adapterHost('Linux', loaded: ['posi']);
    $shared = adapterInterview($host, Adapter::NATIVE);

    expect($shared->extensions_selected)->toBe(['php-io-extensions/gpiod', 'php-io-extensions/chardev', 'php-io-extensions/drm'])
        ->and($shared->extension_results)->toBe(['gpiod' => 'installed', 'chardev' => 'installed', 'drm' => 'installed']);
});

it('has nothing to install when the adapter\'s extensions are loaded', function () {
    $shared = adapterInterview(adapterHost('Darwin', loaded: ['ftdi']), Adapter::FTDI);

    expect($shared->extensions_note)->toBe('Nothing to install: ftdi (installed).')
        ->and(isset($shared->extension_results))->toBeFalse();
});

it('asks for the route by name on a run with no terminal', function () {
    $shared = adapterInterview(adapterHost('Darwin'), Adapter::FTDI, via: null);

    expect($shared->extensions_note)->toBe('Name the route with --via on a non-interactive run: installer, pie, packages.');
});
