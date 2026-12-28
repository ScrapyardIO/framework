---
okf_version: "0.2"
---

# scrapyard-io/framework — knowledge bundle

GPIO framework for Venusian. Five protocol transports (Digital, I2C, SPI, UART, PWM), lent memory, the integrated-circuit vocabulary and catalog. Blocking by default; loop-aware waits, `watch()` mail and `via()` offloading when IOPools is bound. Hardware drivers live in the `microscrap/scrapyard-*` adapters, chip drivers in `dept-of-scrapyard-robotics/*`.

Read this index first, then only the concepts the task needs. Every concept is `status: draft` until a human verifies it.

# Concepts

* [overview.md](/overview.md) - what ships at 0.12.4, tree, counts, stack position, CI
* [gpio-protocols.md](/gpio-protocols.md) - protocol managers, shared connection lifecycle, what 0.12 ships (Digital, I2C, SPI, PWM, UART)
* [memory.md](/memory.md) - `gpio.memory`: regions and scanouts lent by address until disconnected
* [integrated-circuits.md](/integrated-circuits.md) - chip kinds, transports, Bootable, DataRegister; the `circuit` catalog and conjure()
* [display-panels.md](/display-panels.md) - DisplayPanel base plus WindowAddressable / RefreshesOnCommand / Switchable, RefreshMode, the consumer rule
* [packaging.md](/packaging.md) - nine `gpio/*` splits, Core unsplit, dependency direction
* [releasing.md](/releasing.md) - a vX.Y.Z tag runs the suite, then splits every component to general-purpose-io with the same tag
* [dev-commands.md](/dev-commands.md) - `scrapyard-io:install`: an application on an adapter (native, ftdi); `scrapyard:ext`: posi, gpiod, chardev, drm, ftdi by clone and installer, PIE, or apt / Homebrew

# Log

* [log.md](/log.md)
