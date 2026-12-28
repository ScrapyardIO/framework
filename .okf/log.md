# scrapyard-io/framework Update Log

## 2026-12-28

* **Version**: 0.12.4 in the root manifest. A patch on the 0.12 line: `dev-main` stays `0.12.x-dev` and sibling constraints stay `^0.12.0`. It carries the entry below: the `scrapyard-io:install` command. 0.12.3 was tagged on 2026-12-27 with `TransmitsOffThread` alone, before the command was committed. The overview counts 147 PHP files, with 64 under Contracts and 21 under Core, the true counts.
* **Addition**: [dev-commands.md](/dev-commands.md) — `scrapyard-io:install {--driver=} {--via=}` sets an application up on one adapter: `native` (`microscrap/scrapyard-linux`) or `ftdi` (`microscrap/scrapyard-ftdi`). It publishes `config/gpio.php` when the application has none, sets the adapter's driver as the default of each protocol it serves, and installs the extensions the adapter's package requires through `ExtensionsFlow`, which now takes a `wanted` set and shows no list for it. Three new files under Core: `Console/ScrapyardInstallCommand`, `Setup/Adapter`, `Setup/GpioDefaults`. `venusian/installer` 0.12.0 runs the command from `venusian new`, so that step needs 0.12.4.
* **Verified**: 316 passed (958 assertions) on PHP 8.4.29 ZTS on macOS in this tree, with `tests/Core/ScrapyardInstallTest.php` among them. By hand on macOS in an app made from the 0.12 skeleton, `scrapyard-io:install --driver=ftdi` set the five defaults and `--driver=native` was refused as Linux only; on a Jetson (Linux arm64) `--driver=native` installed gpiod, chardev and drm.

## 2026-12-27

* **Version**: 0.12.3 in the root manifest. A patch on the 0.12 line: `dev-main` stays `0.12.x-dev` and sibling constraints stay `^0.12.0`. It carries the entry below: `TransmitsOffThread`. A package that implements it requires `gpio/contracts` ^0.12.3. The overview counts 144 PHP files, with 64 under Contracts and 18 under Core, the true counts.
* **Addition**: [display-panels.md](/display-panels.md) — `Contracts\IntegratedCircuits\TransmitsOffThread extends TransmitsFromMemory`: `transmitsOffThread(): bool` and `transmitFromOffThread(...): Promise`, `transmitFrom()` queued on the panel's bus for a worker. Until now a consumer could only call the blocking `transmitFrom()`: `via()` was on the bus transports, and no panel contract reached it. Measured on a Pi 5 with an SSD1306 on I2C at 1 MHz, a whole 128×64 frame held the caller's loop about 15 ms. `dept-of-scrapyard-robotics/ssd1306` implements it and Topside's `WiredPanel` consumes it.
* **Verified**: 308 passed (928 assertions) on PHP 8.4.29 ZTS on macOS, in a fresh copy installed from Packagist, with the new `tests/IntegratedCircuits/TransmitsOffThreadTest.php` among them.

## 2026-12-20

* **Version**: 0.12.2 in the root manifest. A patch on the 0.12 line: `dev-main` stays `0.12.x-dev` and sibling constraints stay `^0.12.0`. It carries the entries below for 2026-12-20: `PanelLayout::RGB888` and `PanelLayout::BGR888`. `dept-of-scrapyard-robotics/ws281x` 0.12.0 requires `gpio/contracts` ^0.12.2 for `BGR888`.
* **Addition**: [display-panels.md](/display-panels.md) — `PanelLayout::RGB888`: three bytes a pixel, red, green, then blue, eight bits each. It is the layout the display-panels note already called a row-major B24 buffer, and `dept-of-scrapyard-robotics/ws281x` is the first panel to state it. No other contract changed. Not in a tagged release: the number is Angel's.
* **Verified**: 307 passed (924 assertions) on PHP 8.4.27 NTS on macOS with the case in place.
* **Addition**: [display-panels.md](/display-panels.md) — `PanelLayout::BGR888`: three bytes a pixel, blue, then green, then red. It is the byte order of a muxer's `RGB888` (DRM's, blue lowest in memory), so a panel stating it is handed muxed frames as they are. `dept-of-scrapyard-robotics/ws281x` states it. `RGB888` stays, red first.

## 2026-12-19

* **Version**: 0.12.1 in the root manifest. A patch on the 0.12 line: `dev-main` stays `0.12.x-dev` and sibling constraints stay `^0.12.0`. It carries the two entries below.
* **Update**: [dev-commands.md](/dev-commands.md) — the PIE route of `scrapyard:ext` no longer looks for a `php-config`. PIE is run by the binary running the command and builds for it; Homebrew's thread-safe PHP 8.4 and 8.5 ship a `php-config` whose `--php-binary` answers `NONE`, which `--with-php-config` made PIE refuse. `PhpConfigFinderNode` is removed.
* **Tests**: loop tests wait for what they expect, with a deadline, and hold no elapsed-time upper bounds.

## 2026-12-18

* **Version**: 0.12.0 in the root and the nine component manifests, `dev-main` `0.12.x-dev`, sibling constraints `^0.12.0`, microscrap suggestions `^0.12.0`. `venusian-voyager/*` `^0.12.0`, with the Venusian 0.12 release. Pest v5, since Pest v4 does not install on PHP 8.6; CI runs PHP 8.6 beside 8.4 and 8.5.
* **Update**: [dev-commands.md](/dev-commands.md) — `scrapyard:ext` and `scrapyard:modules` move to the 0.12 line with php-io-extensions and microscrap: `ScrapyardExtension` installs posi and ftdi `^0.12` and `accepts()` takes 0.12.x only; `MicroscrapModule` requires `microscrap/*:^0.12`. Tests and README follow.
* **Removal**: [dev-commands.md](/dev-commands.md) — `scrapyard:modules`, its `ModulesFlow`, `MicroscrapModule`, `ComposerPackage` and nodes, `tests/Core/ModulesFlowTest.php`, `Host::installed()` and the `composer-runtime-api` requirement it needed. `scrapyard:ext` is the one dev command.
* **Update**: [dev-commands.md](/dev-commands.md) — `scrapyard:ext` offers posi and ftdi on macOS, and posi, gpiod, chardev, drm and ftdi on Linux, then asks the route, or takes `--via`: `installer` (clone at the newest v0.12 tag, run its install script), `pie`, or `packages` (the php-io-extensions Homebrew tap or apt repository, for a PHP Homebrew or apt installed). Every route ends with the same load check.

## 2026-12-15
* **Addition**: `Contracts\UART\WakesOnBytes`, which `UARTTransport` implements: `wakes()` hands the port's wakes to something else on the loop, which takes its bytes with `pollBytes()`; the port mails nothing. A sampled port has none. Pinned by `tests/UART/WakesTest.php`.

## 2026-12-15
* **Addition**: `Contracts\Digital\WakesOnEdges`, which `DigitalInputTransport` implements: `wakes()` hands the pin's wakes to something else on the loop, which reads its edges with `pollEdges()`; the pin mails nothing. `Contracts\Digital\DebouncesEdges`: `debounce($microseconds)`, for an adapter whose driver can do it. Suite 304 passed.

## 2026-12-15

* **Addition**: [memory.md](/memory.md), [packaging.md](/packaging.md) — `gpio/memory`, the ninth split: `MemoryManager` as `gpio.memory`, and `Contracts\Memory`. Config gains `gpio.memory.default`, `none`. Pinned by `tests/Memory/MemoryTest.php`.
* **Addition**: [display-panels.md](/display-panels.md) — `StatesLayout::layout(): PanelLayout`, how a panel's bytes are packed, in this framework's own words. The docblocks and the page no longer name a Surface type. Pinned by `tests/IntegratedCircuits/StatesLayoutTest.php`.
* **Update**: [gpio-protocols.md](/gpio-protocols.md) — `I2CException::tooManyMessages()` and `readScattered()`, what an I2C adapter refuses before sending. `TransactionOutcome::$failed_at` names the first segment of whatever was refused as a whole, an spidev message included. 297 passed.

## 2026-12-14

* **Update**: [gpio-protocols.md](/gpio-protocols.md), README — *Transactions*: `Transaction`, `TransactionSegment`, `SegmentKind`, `TransactionOutcome`, `Transacts` in `Contracts\NutsAndBolts`; `TransactionRunner`, `TransactionReplay`, `TransactionJob`, `I2CMessages`, `I2CMessage` in `NutsAndBolts`. No existing contract changed. Pinned by `tests/NutsAndBolts/TransactionTest.php`, `tests/SPI/TransactionTest.php`, `tests/I2C/TransactionTest.php`.
* **Update**: `I2CTransport::MAX_MESSAGE` is the enum `Contracts\I2C\I2CMessageLimit`.
* **Version**: root 0.11.5, sibling constraints `^0.11.5`. Not tagged.

## 2026-12-02

* **Update**: [display-panels.md](/display-panels.md), README — `Contracts\IntegratedCircuits\TransmitsFromMemory extends DisplayPanel`: `transmitFrom(int $origin_x, int $origin_y, array $spans, ?int $frame_width = null, ?int $frame_height = null): void`, the bytes at `[address, length]` spans in this process, packed per the chip's format, valid until it returns; `CircuitException` when the chip's connection cannot send from memory. `transmit()` unchanged; `DisplayPanel`'s and `PipeablePanel`'s docblocks say where it stands. The no-Surface walk of `src/` the page describes was gone from the suite; it is back beside the contract's shape in `tests/IntegratedCircuits/TransmitsFromMemoryTest.php`. 280 passed on Homebrew PHP 8.4 NTS and ZTS.

## 2026-12-01

* **Update**: [gpio-protocols.md](/gpio-protocols.md) — `Contracts\I2C\WritesLeadFromMemory::writeLeadFrom(array|string $lead, array $spans): int`: an I2C bus that sends a lead, then spans of memory, as one write (one message, one START), refused past 8192 bytes, never cut. `OffloadedI2C::writeLeadFrom(): Promise<int>` rides `MemoryWrite` with a lead, under the same process check; `cannotWriteFromMemory()` now names the contract the transport lacks. No transport implements it yet in this package. Pinned by `tests/I2C/WritesLeadFromMemoryTest.php`, `tests/NutsAndBolts/MemoryWriteTest.php`, `tests/I2C/OffloadTest.php`; 278 passed on Homebrew PHP 8.4 NTS and ZTS.
* **Update**: [gpio-protocols.md](/gpio-protocols.md) — *Send from memory*: `OffloadedSPI` and `OffloadedI2C` gain `writeFrom(array $spans): Promise<int>`, a `MemoryWrite` job (spans + the maker's process id) on the bus's queue. The job refuses before touching the bus in another process (`GPIOLevelException::memoryInAnotherProcess()`, the pool must run threads) and on a transport without `WritesFromMemory` (`cannotWriteFromMemory()`); why it checks there, not by pool name. Part B adds I2C and the FTDI bridges. Pinned by `tests/NutsAndBolts/MemoryWriteTest.php`, `tests/SPI/OffloadTest.php`, `tests/I2C/OffloadTest.php`; 272 passed on Homebrew PHP 8.4 NTS and ZTS.
* **Revision**: [display-panels.md](/display-panels.md), README — `WritesFromMemory` moves from `Contracts\SPI` to `Contracts\NutsAndBolts`, beside `BusJob`: sending from memory is not SPI's alone. Same `writeFrom(array $spans): int`; its `@throws` names `GPIOLevelException`, each protocol throwing its own subclass. No alias is left in `Contracts\SPI`. `PipeablePanel::pixelBus()` follows; neither docblock names a user. Pinned by `tests/NutsAndBolts/WritesFromMemoryTest.php`.
* **Correction**: [display-panels.md](/display-panels.md) and `DisplayPanel`'s docblock — a panel driver answers a `Surface\NutsAndBolts\FormatSpec` from its own `formatSpec()`; the `Surface\Contracts\Framebuffers\FormatSpecification` they named is gone. The rule stands: `gpio/contracts` names no Surface type.

## 2026-10-28

* **Version**: 0.11.0, with the Venusian 0.11 ecosystem. Root and the eight component manifests: `version` 0.11.0, `dev-main` → `0.11.x-dev`, `venusian-voyager/*` and `gpio/*` `^0.11.0`, PHP `~8.4.27||^8.5.12` (the framework's patched floor), microscrap suggestions `^0.11.0`.
* **Update**: [dev commands](/dev-commands.md) move to the 0.11 line with php-io-extensions and microscrap: `ScrapyardExtension` installs `posi` / `ftdi` `^0.11` and `accepts()` takes 0.11.x only (0.10.x now counts as off the line); `MicroscrapModule::requirement()` is `^0.11`. [overview](/overview.md), [gpio protocols](/gpio-protocols.md), [packaging](/packaging.md), README; dev-commands notes that `venusian-voyager/console` 0.11.0 ships `ChecklistPrompt`, which the interviews do not use yet. 261 passed on Homebrew PHP 8.4 NTS and ZTS.

## 2026-10-14

* **Creation**: [releasing.md](/releasing.md) — `split.yml` on a `v*` tag: `tests.yml` gates, `.github/split.sh` splits all eight components to `general-purpose-io` with the same tag.
* **Update**: the eight component manifests alias `dev-main` to `0.10.x-dev` (were `0.9.x-dev`).

## 2026-10-04
* **Update**: [display-panels.md](/display-panels.md) — `PipeablePanel` (extends `WindowAddressable`: `openWindow()`, `pixelBus()`) and `SPI\WritesFromMemory` (`writeFrom()` of `[address, length]` spans); `SPIException::memoryNeedsNativeBitOrder()`. Pinned by `tests/SPI/WritesFromMemoryTest.php`.
* **Creation**: [dev-commands.md](/dev-commands.md) — `scrapyard:ext` installs ext-posi / ext-ftdi through PIE, `scrapyard:modules` the microscrap packages the OS and loaded extensions allow, through Composer; both registered by the aggregate provider.
* **Update**: [overview.md](/overview.md), [packaging.md](/packaging.md) — Core 20 files (115 total); root requires `venusian-voyager/{console,process,workflows}`, `laravel/prompts`, `symfony/{filesystem,process}`, `composer-runtime-api`; `mockery/mockery` in require-dev.
* **Update**: [packaging.md](/packaging.md) — planned `microscrap/scrapyard-rpc` adapter for the UNO Q / VENTUNO Q: header pins live on the MCU, reached from Linux over `arduino-router` MessagePack-RPC.
* **Revision**: [overview.md](/overview.md), [packaging.md](/packaging.md) — 0.10.0 on `venusian-voyager/*` ^0.10.0. `gpio/digital` and `gpio/uart` now require `venusian-voyager/io-pools`: their `EdgeWatch` / `PortWatch` extend its `WakeSource`. `gpio/contracts`, `gpio/nuts-and-bolts`, `gpio/i2c`, `gpio/spi`, `gpio/pwm` drop it: they import contracts only. File counts unchanged.
* **Update**: [gpio-protocols.md](/gpio-protocols.md) — `via(?string $pool)` offloads to a 0.10 worker pool: `'thread'`, `'process'`, or null for the thread pool when it is on and the process pool otherwise; an unknown or switched-off pool throws `InvalidArgumentException`. 0.9 work targets (`sync`, `defer`, `queue`, …) are gone, and so are `noWorkTargets` / `offloadTargetDiscardsResult` (`noWorkerPools` replaces the first). Watches wake on their streams (`Readable` wakes) instead of ticking every turn; a sampled pin or port samples on its own `.sampler` timer.

## 2026-09-25
* **Removal**: `dock-resource.md` — the `gpio` dock resource does not exist in 0.9; transports ride the IOPools `Loop` directly ([gpio-protocols.md](/gpio-protocols.md)).
* **Removal**: `known-gaps.md` — every entry was resolved or about removed code: the suite installs from Packagist (microscrap `require-dev` dropped), CI runs it, About, the dock, the Pi dock proof and the unloadable `CarrierTransport` are gone.
* **Revision**: [overview.md](/overview.md) — 0.9.0: `venusian-voyager/*` components, Core = the aggregate provider only, no MagicAliases, no dock, 96 files recounted, CI.
* **Revision**: [packaging.md](/packaging.md) — 0.9 manifests: `gpio/digital` now requires `gpio/nuts-and-bolts` (its transports extend `CarrierTransport`; alone it could not load them); dead `aliases` entries dropped from five splits; container keys instead of aliases; requires table recomputed.
* **Revision**: [integrated-circuits.md](/integrated-circuits.md) — the catalog is reached as `app('circuit')`; no `Circuit` alias.
* **Update**: [gpio-protocols.md](/gpio-protocols.md) — UART ships: one port per connection, timed reads, `readUntil`, chunked writes, modem lines, loop-aware waits and `watch()`; Linux VMIN=0 + `ppoll`, USB sampled with async sends; `FtdiBridge` keeps one engine per FTDI interface.
* **Update**: [gpio-protocols.md](/gpio-protocols.md) — PWM ships: 0.8 calls on I2C's lifecycle, `via()` with one queue per channel, `PWMChannelGig` with the driver's worker arguments; Linux export ready-wait on the loop.
* **Update**: [gpio-protocols.md](/gpio-protocols.md) — SPI `via()`: per-bus queue, `select()` takes the bus from it; Linux clock on every transfer + cross-process bus lock (`spi_open` included); MPSSE pump over a link, one turn per `select()`.
* **Update**: [gpio-protocols.md](/gpio-protocols.md) — SPI `via()`: one queue per bus, `SPIBusGig` with bus settings and slave clock, `select()` takes the bus from the queue. Shared `OffloadsBusJobs` trait; `noEventLoop` / `noWorkTargets` / `offloadTargetDiscardsResult` live on `GPIOLevelException`.

## 2026-09-24
* **Update**: [gpio-protocols.md](/gpio-protocols.md) — SPI ported: lifecycle, `writeRead`, `select`, per-slave `speed`; Linux chip select held across spidev messages; FT232H chip selects = DigitalIO pins, idling high.
* **Update**: [gpio-protocols.md](/gpio-protocols.md) — I2C `via()`: pool `BusGig` on Linux, recorded-transaction USB pump on MPSSE, per-key queue, 8192-byte cap, busy-bus rule.
* **Update**: [gpio-protocols.md](/gpio-protocols.md) — review fixes: blocking calls wait only for earlier jobs; MPSSE pump turns + segmented transactions; `close()` refuses `via()`; queue target refused.
* **Update**: [gpio-protocols.md](/gpio-protocols.md) — rewritten for 0.9: two protocols (Digital, I2C), shared connection lifecycle, I2C `bulkWrite` framing, FT232H context ownership. Dropped the dock and About text; neither exists in 0.9.

## 2026-09-18
* **Addition**: [integrated-circuits.md](/integrated-circuits.md) — the catalog is back, ported from 0.7 `Circuits` onto the renamed component and the new interfaces. `IntegratedCircuits\{CircuitRegistry,PendingCircuit,IntegratedCircuitsServiceProvider}`, `Support\{CircuitAttributeInspector,CircuitProfileWriter,CircuitProfileParamPrompter}`, `Console\CircuitMakeProfileCommand` with the `ScaffoldsCircuitProfiles` trait, `Core\MagicAliases\Circuit`, and `config/circuits.php` back with an `attachProfile` note. `CircuitTransport`, `CircuitConsoleCommand` and the `#[IntegratedCircuit]` / `#[Pinout]` attributes went into `Contracts\IntegratedCircuits` rather than the concrete component. `CircuitException` grew named constructors for all of it. Not ported: `CircuitCatalogAboutRows`, whose About section is commented out in the aggregate provider. `gpio/integrated-circuits` now requires `venusian-voyager/{console,contracts,nuts-and-bolts}` and declares its provider. 22 new tests; suite 184.
* **Fix**: `bootedApplication()` moved from `tests/Core/ProviderBootTest.php` into `tests/Pest.php` — as a global helper inside a test file it vanished from any filtered run, so `vendor/bin/pest tests/IntegratedCircuits` fataled while the whole suite passed.
* **Correction**: [display-panels.md](/display-panels.md) — `DisplayPanel` no longer extends Surface's `FormatSpecification`. That import made `gpio/contracts` depend on `venusian-surface/contracts`, and every protocol split plus both `scrapyard-*` adapters require `gpio/contracts` — a fan board would have needed a graphics package. A panel driver implements both interfaces (SSD1306 and ST77xx already did) and `EmbeddedDisplayManager::attach()` asks for `DisplayPanel&FormatSpecification`. A test now walks `src/` and fails on any `use Surface\`.
* **Proof**: the suite runs standalone for the first time, through temporary path repositories for `venusian/framework` and the eleven local `microscrap/*` at 0.8.0 (`--ignore-platform-req` for `ext-posi` and `ext-ftdi`): 162 passed. The published-Packagist gap in [known-gaps.md](/known-gaps.md) stands; this was a scaffold, torn down after.
* **Removal**: `circuits.md` — every source it named was deleted when `Circuits` was renamed `IntegratedCircuits`. With it went `config/circuits.php`, `tests/Circuits/*` and two fixtures (all on the old namespace), and the dead `Analog` / `Circuits` / `Common` / `GPIOProtocolFactory` / `Vessel` imports plus the commented `GPIOProtocolManager` bindings in `ScrapyardIOServiceProvider`. `tests/Common/` → `tests/NutsAndBolts/`.
* **Creation**: [integrated-circuits.md](/integrated-circuits.md) — what the rename kept: `Sensor` / `Actuator` / `DisplayPanel` as interfaces (0.7 had abstract `Types\*`), `ReadWriter` and `DataCommander` transports, `BootSequence` + `BootScaffolding` trait + `Bootable`, `DataRegister`. What it had dropped — registry, `PendingCircuit`, profiles, `Circuit` alias, `circuit:make-profile`, the attributes, `CircuitTransport` — is the gap the Addition above closed.
* **Correction**: [overview.md](/overview.md) — nine dirs not ten, eight splits not nine, and the file counts recomputed (168 was stale). They stand at 104 once the catalog lands: Contracts 50, Core 4, Digital 8, I2C 7, IntegratedCircuits 11, NutsAndBolts 3, PWM 7, SPI 7, UART 7.
* **Correction**: [packaging.md](/packaging.md) — the real eight-split dependency table; protocols suggest the `microscrap/scrapyard-linux` / `scrapyard-usb` adapters, not the low-level bindings; the 0.7 `i2c`/`spi` → `digital` edge is gone; `i2c` and `uart` reach `gpio/nuts-and-bolts` for the bytes helpers; the one `Voyager\System` import left is in unsplit Core.
* **Correction**: [gpio-protocols.md](/gpio-protocols.md) — five providers aggregated, not seven; the About call is commented out and its probes name the wrong package set.
* **Correction**: [known-gaps.md](/known-gaps.md) — dropped the Analog entries (component gone) and the driver entries that moved to the `scrapyard-*` adapters; added that `require-dev` on seven `microscrap/*` at `^0.8.0` cannot resolve (Packagist has them at 0.7.0 while both adapters are at 0.8.0), that `config/gpio.php` lost its per-protocol `enabled` flags, and that `NutsAndBolts\CarrierTransport` is unloadable.
* **Removal**: `tests/{I2C/I2CBusScannerTest,UART/UARTTest}.php` and the `Fake{I2C,UART,DigitalIO}Driver` fakes — `I2CBusScanner`, `UART\{Adapters,Bus,Factory}\*` and `Contracts\Digital\DigitalIODriver` were dropped in the 0.8 connection-layer redesign and exist in no package, adapters included. `ExceptionRootTest` moved off `Contracts\Common\GPIOException` to `Contracts\NutsAndBolts\GPIOException`.
* **Addition**: [display-panels.md](/display-panels.md) — `DisplayPanel` declares `transmit(origin_x, origin_y, raw_data, ?frame_width, ?frame_height)`; new children `WindowAddressable` (marker), `RefreshesOnCommand` (`refresh(RefreshMode)`), `Switchable` (`setDisplay(bool)`); `RefreshMode` enum. Shape pinned by `tests/Contracts/DisplayPanelContractsTest.php`. (It also extended Surface's `FormatSpecification`; corrected above the same day.)

## 2026-09-18
* **Revision**: [integrated-circuits](/integrated-circuits.md) — the catalog is `conjure()` over the per-chip `circuits.<slug>` config each chip package ships and publishes. It reads `default_config` or a named config, and calls the chip's own public static factory with that config's keys as named arguments; the factory is named after the config unless the entry sets `protocol`. Undeclared keys drop, a missing required parameter errors by name, `addCircuit()` skips a non-`IntegratedCircuit` class rather than taking the boot down.
* **Removal**: the 0.7-shaped catalog that had been ported in — `PendingCircuit`, `CircuitTransport`, `CircuitConsoleCommand`, the `#[IntegratedCircuit]` / `#[Pinout]` attributes, `CircuitAttributeInspector`, `CircuitProfileWriter`, `CircuitProfileParamPrompter`, `circuit:make-profile`, and the single root `config/circuits.php`. The wiring already lived in the chip packages' configs; nothing needed scaffolding.
* **Proof**: an ST7789 over an FT232H conjured from `config/circuits/st7789.php` and drew on the bench through Surface's `EmbeddedDisplay::panel('st7789')`. Suite: 168 passed.

## 2026-09-16
* **Revision**: [dock-resource.md](/dock-resource.md) — resource ported onto the connection layer: `DigitalInputTransport` is the `EdgeSource`, `UARTTransport` the `ByteSource`; `DigitalIOConnectionDriver::input()` binds the device so edge mail is `gpio.edge.<device>.<offset>` (the posix/MPSSE offset collision closed). Two verbs added, `every(name, work, ticks)` → `Recurrence` and `stream(name, write, bytes, chunk)` → `Presumption` with progress; tick order is sources, deferred, recurrences, streams; snapshot rule covers all three. `registerDockResource()` re-enabled in the aggregate provider's `boot()`.
* **Addition**: `GPIOException::{recurrenceInFlight, invalidCadence, streamInFlight, invalidChunk}`; `Contracts\Core\Recurrence`.
* **Proof**: surface-dev boot lists dock resources `http, gpio, os`; cadence-2 recurrence ran twice in four pumps; 10-byte stream in 4-byte chunks settled with 10. Dry suite: `tests/Core`, `tests/Contracts`, `tests/Connections`, `tests/Providers` — 144 passed.
* **Removal**: `tests/Digital/DigitalInputPinTest.php`, `tests/UART/UARTBusByteSourceTest.php` (classes gone); replaced by `tests/Connections/TransportsAreDockSourcesTest.php`.

## 2026-09-15
* **Correction**: [packaging.md](/packaging.md) — `gpio/contracts` actually imports `Voyager\Contracts\IOPools\{IOResourceDriver,Occurrence,Completion}` and the concrete `Voyager\IOPools\Presumption`, so it requires `venusian-voyager/contracts` and `venusian-voyager/io-pools`, not `php` alone; added the rule that every `gpio/*` package still needs a booted Venusian application at runtime for `config()`/`app()`. `AGENTS.md`'s dependency-direction line corrected to match.
* **Addition**: [known-gaps.md](/known-gaps.md) — `gpio/contracts`' concrete `Presumption` dependency (no upstream interface yet); the Pi proof only covers `defer()` over I2C, not posix `watch`/`receive` or MPSSE/FTDI polling; no hardware-tagged Pest group exists.
* **Correction**: [overview.md](/overview.md) — recomputed file counts (168 total, Contracts 48, Core 4, was 160/41/3); dropped the wave-numbered port-plan table for a plain port-lineage note; stripped task/wave journal phrasing bundle-wide.
* **Correction**: [dock-resource.md](/dock-resource.md) — noted the MPSSE sample is one USB transaction bounded by the FTDI latency timer, not a zero-wait poll; noted `gpio.edge.<n>` names collide between a posix line offset and an MPSSE pin index of the same number.
* **Fix**: `GPIOProtocolManager::protocol()` threw on an undefined `GPIOException::invalidProperty()` for an unknown protocol name; added `GPIOException::unknownProtocol()`.
* **Fix**: `UsbDigitalIODriver::pollEdges()` read the pin twice on a cold poll; now primes the cache with one read and returns no events, or diffs the cache against one fresh read.
* **Proof**: `examples/pi-dock-proof.php` ran on the Pi 5 (`fnk0107`) against the FNK0107 fan board at 0x21 on i2c-1. One `tick()` ran five `defer()` transfers: brand `FREENOVE`, version `20251015_V1.0`, temp 40 C, LED mode static, all LEDs blue; all five `ok=yes`; a second tick returned the LEDs to rainbow. `vendor/bin/pest` on the Pi: 43 passed.
* **Creation**: [dock-resource.md](/dock-resource.md) — the gpio resource landed.

## 2026-09-14
* **Creation**: bundle seeded for 0.8.0 — overview, gpio-protocols, circuits, packaging, known-gaps. Port from `scrapyard-io/gpio-framework` 0.7.0 per `docs/superpowers/specs/2026-09-14-gpio-framework-0-8-port-design.md`.
