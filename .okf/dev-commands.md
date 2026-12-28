---
type: Module
title: scrapyard-io:install and scrapyard:ext
description: The dev commands that set an application up on an adapter and a machine up for ScrapyardIO — posi, gpiod, chardev, drm and ftdi, by clone and installer, PIE, or apt and Homebrew packages.
resource: src/GeneralPurposeIO/Core/
tags: [console, computer, extensions, pie, apt, homebrew, workflows]
status: draft
generated: { by: claude-opus-5-5/claude-code, at: "2026-10-04T23:40:00Z" }
sources:
  - id: provider
    resource: src/GeneralPurposeIO/Core/Providers/ScrapyardIOServiceProvider.php
    title: ScrapyardIOServiceProvider
  - id: ext
    resource: src/GeneralPurposeIO/Core/Extensions/
    title: ExtensionsFlow, ScrapyardExtension and the nodes
  - id: setup
    resource: src/GeneralPurposeIO/Core/Setup/
    title: Adapter and GpioDefaults
  - id: host
    resource: src/GeneralPurposeIO/Core/Host.php
    title: Host
  - id: tests
    resource: tests/Core/
    title: Pest coverage for the interview
  - id: install-ext
    resource: venusian/framework:src/Voyager/Core/Extensions/
    title: venusian/framework install:ext, the pattern scrapyard:ext follows
---

# Use

```bash
php computer scrapyard-io:install                               # pick the adapter, then the route
php computer scrapyard-io:install --driver=ftdi --via=packages  # that adapter, that route, no questions
php computer scrapyard:ext                    # list, pick, then pick the route
php computer scrapyard:ext ftdi --via=pie     # that one, that route, no questions
```

Both registered by `ScrapyardIOServiceProvider::registerCommands()`: each class bound as a singleton, then `commands()`. The console builds its list through Symfony's `ContainerCommandLoader`, whose `has()` asks the container, so an unbound command never lists.[^provider] Names: `install:ext` belongs to venusian/framework.

Exit 0: everything asked for `installed`, nothing to install, or nothing selected. Exit 1 otherwise. A non-interactive run with no name ends with the list of names, and with no `--via` the list of routes.

# scrapyard-io:install

Sets an application up on one adapter (`Setup\Adapter`), whose value is the driver name its package registers and what `--driver` takes.[^setup]

| `--driver` | Package | Protocols given the default | Extensions |
|---|---|---|---|
| `native` | `microscrap/scrapyard-linux` | uart, i2c, spi, digital-in, digital-out, pwm | posi, gpiod, chardev, drm |
| `ftdi` | `microscrap/scrapyard-ftdi` | uart, i2c, spi, digital-in, digital-out | ftdi |

* Adapter: `--driver`, or a `select` of the adapters this operating system can have, with a `note` naming the rest. An adapter is refused where one of its extensions is (`ScrapyardExtension::unsupportedOn()`), so `native` is Linux only. Unknown name, refused adapter, or no `--driver` on a non-interactive run: an error naming the choices, exit 1.
* Config: `vendor:publish --tag=gpio-config` when the application has no `config/gpio.php`, then `GpioDefaults::apply()` rewrites `'<protocol>' => ['default' => '<name>'` for each protocol the adapter serves. A protocol the file has no default for is named in a warning and left.
* Extensions: `ExtensionsFlow` with the bag's `wanted` set to the adapter's extensions. `ExtensionStateNode` selects the installable ones and shows no list; with none installable the note reads `Nothing to install: …`. The route is `--via`, or asked, as below.
* The adapter's package is not required by the command: Composer refuses it until its extensions load. The last line names it, `composer require <package>`, or says the package is already installed.

Exit 0: every extension `installed`, or nothing to install. Exit 1 otherwise; the driver is then already the default, and the warning says to run `scrapyard:ext`.

# scrapyard:ext

Same interview as venusian's `install:ext`[^install-ext] over `ScrapyardExtension`: posi, gpiod, chardev, drm, ftdi, each `php-io-extensions/<name>`, on the ^0.12 line.[^ext]

```
ExtensionStateNode → ExtensionSelectNode → RouteSelectNode ─┬─ run-installers   → InstallerNode
                                                             ├─ install-packages → PackageInstallNode
                                                             └─ find-pie         → PieFinderNode ─→ ExtensionInstallNode
                                                                                    └─ install-pie → PieInstallNode ─┘
```

* State: Windows → `not on Windows` (every `php-ext` manifest excludes it). gpiod, chardev, drm off Linux → `Linux only`. Loaded on the ^0.12 line (`ScrapyardExtension::accepts()`) → `installed`. Loaded off the line (0.11.x or older) → installable; the row reads `ftdi (0.9.0 loaded, replaced by ^0.12)`.
* Route (`InstallRoute`, `--via`): asked after the extensions, or taken from `--via`; a route this machine cannot take is named with its reason. Its probe: `[php, -r, PHP_MAJOR.MINOR + -zts]` gives the series (`8.4`, `8.4-zts`).
  * `installer`: needs git. Per extension: `git ls-remote --tags --refs <repo> v0.12.*`, highest tag on the line, `git clone --depth 1 --branch <tag>` into a temporary directory, `bash <clone>/install-macos.sh|install-debian-trixie.sh <php>` on the terminal (the Linux script asks for sudo itself); the directory is removed after.
  * `pie`: PIE always `[PHP_BINARY, pie, install, <package>:^0.12]` with no target option, so it builds for the binary running the command; found on PATH or `~/.local/bin`, else offered as a download + `self-verify`; `pie install <package>:^0.12`. Rules as install:ext.
  * `packages`, macOS: needs `brew`, and the binary must resolve under `$(brew --prefix)/Cellar/`. One `brew install php-io-extensions/tap/php<series>-<name>…`; a thread-safe series first `brew trust --formula shivammathur/php/<its formula>`, since its formulae depend on it.
  * `packages`, Linux: needs `apt-get`, `/etc/os-release` `VERSION_CODENAME` trixie, noble or resolute (`AptRelease`), and `dpkg -S <binary>` owning the binary. Without `/etc/apt/sources.list.d/php-io-extensions.list` the repository is added as its README does (`PackageSource`): keyring into `/etc/apt/keyrings`, the line into sources.list.d. Then `apt-get update` and one `apt-get install -y php<series>-<name>…`, through sudo unless `id -u` is 0.
  * Both package routes: PHP 8.4, 8.5, 8.6 only.
* Check after each install, every route (`LoadCheck`): `[php, -r, "echo phpversion('<ext>');"]`. Outcomes: `installed` · `failed (<what> exit code N)` · `failed (<message>)` · `installed by <PIE|the installer|Homebrew|apt>, but {php} does not load it` · `… but {php} loads <version>`. A package route's failure fails every extension in it.

# Prompt

Plain `laravel/prompts` `multiselect` + a `note` naming the rows that cannot be installed and why; installable rows start selected. The route is a `select` + a `note` naming the routes this machine cannot take. Not venusian's `ChecklistPrompt`: `venusian-voyager/console` 0.10.0 did not ship it. 0.11.0 does (`Voyager\Console\Prompts\ChecklistPrompt`); these rows still use `multiselect`.

# Host

`Core\Host`: PHP binary, OS family, `extensionVersion()` (`phpversion()`), home, `realPath()`, `temporaryDirectory()`, `write()`, `exists()`, executable lookup, download, `run()` over `Voyager\Process\Factory`. Tests subclass it (`tests/Fixtures/DescribedHost`) and fake the factory.[^host][^tests]

# Not covered by Pest

Real PIE, git, brew and apt runs, downloads, sudo prompts, either command's `handle()`. `tests/Core/ScrapyardInstallTest.php` covers `Adapter`, `GpioDefaults` and the flow's `wanted` set; `scrapyard-io:install` itself was proved by hand 2026-12-27 in an app made from the 0.12 skeleton (ftdi on macOS, native on a Jetson). Proved by hand 2026-10-04 in a 0.10 app copy on macOS (php84): `scrapyard:ext ftdi` replaced a loaded 0.9.0 with 0.10.0 through PIE.

[^provider]: ScrapyardIOServiceProvider
[^ext]: ExtensionsFlow, ScrapyardExtension and the nodes
[^setup]: Adapter and GpioDefaults
[^host]: Host
[^tests]: Pest coverage for the interview
[^install-ext]: venusian/framework install:ext, the pattern scrapyard:ext follows
