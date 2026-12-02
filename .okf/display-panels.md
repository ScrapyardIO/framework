---
type: Concept
title: Display panels
description: DisplayPanel and its children — the contract a pixel panel exposes so Surface EmbeddedDisplays can draw for it. Base plus WindowAddressable (and PipeablePanel under it), TransmitsFromMemory, RefreshesOnCommand, Switchable; NutsAndBolts\WritesFromMemory for the bus.
tags: [contracts, integrated-circuits, display, panel, surface]
status: draft
generated: { by: claude-opus-5-5/claude-code, at: "2026-12-02T02:53:45Z" }
sources:
  - id: panel
    resource: src/GeneralPurposeIO/Contracts/IntegratedCircuits/DisplayPanel.php
    title: DisplayPanel
  - id: window
    resource: src/GeneralPurposeIO/Contracts/IntegratedCircuits/WindowAddressable.php
    title: WindowAddressable
  - id: refresh
    resource: src/GeneralPurposeIO/Contracts/IntegratedCircuits/RefreshesOnCommand.php
    title: RefreshesOnCommand
  - id: mode
    resource: src/GeneralPurposeIO/Contracts/IntegratedCircuits/RefreshMode.php
    title: RefreshMode
  - id: switch
    resource: src/GeneralPurposeIO/Contracts/IntegratedCircuits/Switchable.php
    title: Switchable
  - id: memory
    resource: src/GeneralPurposeIO/Contracts/NutsAndBolts/WritesFromMemory.php
    title: WritesFromMemory
  - id: from-memory
    resource: src/GeneralPurposeIO/Contracts/IntegratedCircuits/TransmitsFromMemory.php
    title: TransmitsFromMemory
  - id: tests
    resource: tests/IntegratedCircuits/TransmitsFromMemoryTest.php
    title: TransmitsFromMemory shape and the no-Surface walk
---

# Shape

`DisplayPanel extends IntegratedCircuit`, nothing else. Three verbs of its
own: `width()`, `height()`,
`transmit(int $origin_x, int $origin_y, array $raw_data, ?int $frame_width = null, ?int $frame_height = null): void`.
Null width or height = whole panel. The signature is the one SSD1306 and
ST77xx already had; the contract caught up with the chips.[^panel][^tests]

# Packing is Surface's word, and stays out of here

A panel driver also answers a `Surface\NutsAndBolts\FormatSpec` from its
own `formatSpec()`, and Surface asks for both. `DisplayPanel` briefly
extended Surface's format interface; that
put `use Surface\...` inside `gpio/contracts`, which every protocol split
and both `scrapyard-*` adapters require — a PWM fan board would have pulled
in a graphics package to say nothing about pixels. The direction is one way:
Surface may require `gpio/contracts`, never the reverse. A test walks `src/`
and fails on any `use Surface\` that reappears.

Children, each `extends DisplayPanel`:

| Child | Adds | Who |
|---|---|---|
| `WindowAddressable` | nothing — a marker: `transmit()` honours origin and size | SSD1306, ST7735 / ST7789 / ST7796 |
| `PipeablePanel` (extends `WindowAddressable`) | `openWindow(x, y, w, h)`: window + memory write started, data line high; `pixelBus(): ?WritesFromMemory` | ST7735 / ST7789 / ST7796 on spidev |
| `TransmitsFromMemory` | `transmitFrom(int $origin_x, int $origin_y, array $spans, ?int $frame_width = null, ?int $frame_height = null): void`: `transmit()` with the bytes at `[address, length]` spans in this process, packed per the chip's format, valid until it returns; the chip frames them for its own connection; `CircuitException` when that connection cannot send from memory | SSD1306 (I2C, SPI) |
| `RefreshesOnCommand` | `refresh(RefreshMode $mode = RefreshMode::FULL): void` | ePaper (SSD1608, JD79661, Spectra 6) — no package yet |
| `Switchable` | `setDisplay(bool $on): void` | SSD1306, ST77xx |

`RefreshMode` is string-backed: `FULL = 'full'`, `PARTIAL = 'partial'`.[^mode]

# Why children, not one fat interface

- **NeoPixel strips and matrices, MAX7219 chains, HUB75** have no address
  window: the whole strip streams every time. They implement the base only;
  a consumer sends whole frames.
- **ePaper** separates the RAM write from the visible update, which takes
  seconds and picks a LUT. `transmit()` writes, `refresh()` shows.
- **TFT and OLED** show on write. They never implement `RefreshesOnCommand`.
- Serpentine order and GRB channel order on a NeoPixel matrix are wire
  details the driver permutes on `transmit()` from a row-major B24 buffer.
  Planar ePaper receives its planes concatenated in palette order from one
  Surface `flush()` and splits at the plane size it knows.

# Consumer rule (Surface EmbeddedDisplays)

`WindowAddressable` → send damage regions. Otherwise → whole frame. `PipeablePanel` → per region `openWindow()`, then `pixelBus()->writeFrom([[address, length], …])`: the window's bytes sent from memory in this process, no PHP bytes. `NutsAndBolts\WritesFromMemory::writeFrom()`: spans in order as one write to the slave, addresses trusted; it throws the protocol's own `GPIOLevelException` subclass when the bus cannot send from memory as configured, on SPI `SPIException::memoryNeedsNativeBitOrder()` where bits are reversed in software.
`TransmitsFromMemory` → `transmitFrom()` with the region's spans; the chip, not the consumer, knows its connection. `transmit()` with a list stays beside it.
`RefreshesOnCommand` → `refresh()` once per frame after the last transmit.
`Switchable` → `setDisplay(false)` on close, and show/hide map to it.

# Not here

A `Maintained` child (periodic VCOM toggle, Sharp memory LCD) is named but
not written: no panel on the bench needs it.

[^panel]: DisplayPanel
[^window]: WindowAddressable
[^refresh]: RefreshesOnCommand
[^mode]: RefreshMode
[^switch]: Switchable
[^tests]: contract shape tests
