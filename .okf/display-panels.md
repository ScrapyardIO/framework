---
type: Concept
title: Display panels
description: DisplayPanel and its children — the contract a pixel panel exposes so Surface EmbeddedDisplays can draw for it. Base plus WindowAddressable (and PipeablePanel under it), TransmitsFromMemory (and TransmitsOffThread under it), StatesLayout, RefreshesOnCommand, Switchable; NutsAndBolts\WritesFromMemory for the bus.
tags: [contracts, integrated-circuits, display, panel, surface]
status: draft
generated: { by: claude-opus-5-5/claude-code, at: "2026-12-02T02:53:45Z" }
revised: { by: claude-fable-5-2/claude-code, at: "2026-12-27T23:00:00Z", note: "TransmitsOffThread: a send a worker carries out" }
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
  - id: off-thread
    resource: src/GeneralPurposeIO/Contracts/IntegratedCircuits/TransmitsOffThread.php
    title: TransmitsOffThread
  - id: layout
    resource: src/GeneralPurposeIO/Contracts/IntegratedCircuits/StatesLayout.php
    title: StatesLayout and PanelLayout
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

# Packing is stated in this framework's own words

`StatesLayout::layout(): PanelLayout` names how the bytes are packed:
`RGB444_PACKED`, `RGB565_HIGH_BYTE_FIRST` and `RGB666_PADDED` (ST77xx),
`RGB888`, `BGR888` (WS281x lights), `MONO_PAGES` (SSD1306).[^layout] No graphics package is named. Whoever draws
maps a layout to its own pixel formats, never the reverse: `gpio/contracts`
is required by every protocol split, and a PWM fan board must not pull in a
graphics package. A test walks `src/` and fails on any `use Surface\` that
appears.[^tests]

Children, each `extends DisplayPanel`:

| Child | Adds | Who |
|---|---|---|
| `WindowAddressable` | nothing — a marker: `transmit()` honours origin and size | SSD1306, ST7735 / ST7789 / ST7796 |
| `PipeablePanel` (extends `WindowAddressable`) | `openWindow(x, y, w, h)`: window + memory write started, data line high; `pixelBus(): ?WritesFromMemory` | ST7735 / ST7789 / ST7796 on spidev |
| `TransmitsFromMemory` | `transmitFrom(int $origin_x, int $origin_y, array $spans, ?int $frame_width = null, ?int $frame_height = null): void`: `transmit()` with the bytes at `[address, length]` spans in this process, packed in the chip's layout, valid until it returns; the chip frames them for its own connection; `CircuitException` when that connection cannot send from memory | SSD1306 (I2C, SPI) |
| `TransmitsOffThread` (extends `TransmitsFromMemory`) | `transmitsOffThread(): bool`: whether it can as it is connected; `transmitFromOffThread(…same arguments…): Promise`: `transmitFrom()` queued on the panel's bus and carried out by a worker. Settles with null once the panel has the bytes, rejects with what `transmitFrom()` would have thrown from the bus; a wrong rectangle or byte count is thrown at the call, before anything is queued. The memory stays valid until the promise settles | SSD1306 on I2C |
| `StatesLayout` | `layout(): PanelLayout`, the layout `transmit()` takes now | panels that can say it |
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
  details the driver permutes on `transmit()` from a row-major `BGR888` buffer:
  `dept-of-scrapyard-robotics/ws281x` states that layout, blue first in memory,
  which is the byte order a muxer's `RGB888` has.
  Planar ePaper receives its planes concatenated in palette order from one
  Surface `flush()` and splits at the plane size it knows.

# Consumer rule (Surface EmbeddedDisplays)

`WindowAddressable` → send damage regions. Otherwise → whole frame. `PipeablePanel` → per region `openWindow()`, then `pixelBus()->writeFrom([[address, length], …])`: the window's bytes sent from memory in this process, no PHP bytes. `NutsAndBolts\WritesFromMemory::writeFrom()`: spans in order as one write to the slave, addresses trusted; it throws the protocol's own `GPIOLevelException` subclass when the bus cannot send from memory as configured, on SPI `SPIException::memoryNeedsNativeBitOrder()` where bits are reversed in software.
`TransmitsFromMemory` → `transmitFrom()` with the region's spans; the chip, not the consumer, knows its connection. `transmit()` with a list stays beside it.
`TransmitsOffThread` with `transmitsOffThread()` true → `transmitFromOffThread()`, so the caller's loop does not wait for the bus. The consumer owns the memory until the promise settles: it sends from memory nothing else writes meanwhile, has one frame on its way at a time, and waits for it before it lets the memory go. A rejection is a frame the panel did not get; the consumer falls back to `transmitFrom()`. The job reads this process's memory, so the pool `via()` takes must run its workers as threads ([gpio-protocols](/gpio-protocols.md), *Send from memory*): under a process pool the promise rejects with `memoryInAnotherProcess()` and nothing reaches the bus.[^off-thread]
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
[^off-thread]: TransmitsOffThread
[^layout]: StatesLayout, PanelLayout
[^tests]: contract shape tests
