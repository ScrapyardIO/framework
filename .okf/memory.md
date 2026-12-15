---
type: Concept
title: Lent memory
description: gpio.memory lends memory by address until it is disconnected - a region, or a scanout when a display shows it. Drivers come from an adapter.
tags: [memory, scanout, manager]
status: draft
generated: { by: claude-opus-5-5/claude-code, at: "2026-12-15T07:30:00Z" }
sources:
  - id: contracts
    resource: src/GeneralPurposeIO/Contracts/Memory
    title: Contracts\\Memory
  - id: component
    resource: src/GeneralPurposeIO/Memory
    title: Memory
---

# Contracts

- `MemoryRegion`: `address`, `length`, and a `descriptor` when another device can import the memory.
- `LendsMemory`: `region()`, `release()`.
- `Scanout extends LendsMemory`: `width()`, `height()`, `pitch()`, `fourcc()`, `present($rectangles)`. `fourcc()` is DRM's four-character code as an int, so nothing here names a graphics package.

# Lifecycle

`app('gpio.memory')->driver($name)->connectTo($device)->register()`, with `size($bytes)` on the factory for memory that has no size of its own. Then `region($device)` or `scanout($device)`, and `disconnect($device)`.

- One connection per device and driver. A second `connectTo()` is refused.
- After `disconnect()` the lender refuses every call: its address is no longer valid.
- The default, `gpio.memory.default`, is `none`, which says no driver is configured.

# A driver

Extends `MemoryDriver` and implements `open($device, ?int $size): LendsMemory`. A size it has no use for is refused with `MemoryException::takesNoSize()`, a missing one with `needsSize()`.

# Use

A region is a source for `writeFrom()` and a target for `readInto()` on any bus.
