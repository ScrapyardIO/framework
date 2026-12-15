<?php

namespace GeneralPurposeIO\Contracts\Memory;

use GeneralPurposeIO\Contracts\Core\GPIOLevelException;

class MemoryException extends GPIOLevelException
{
    public static function noDriverConfigured(): static
    {
        return new static('No memory driver is configured. Set gpio.memory.default to an installed adapter\'s, or name one.');
    }

    public static function alreadyConnected(string|int $device): static
    {
        return new static("Memory [{$device}] is already connected.");
    }

    public static function notConnected(string|int $device): static
    {
        return new static("Memory [{$device}] is not connected: call connectTo() and register() first.");
    }

    public static function released(string|int $device): static
    {
        return new static("Memory [{$device}] was released: its address is no longer valid.");
    }

    public static function notAScanout(string|int $device): static
    {
        return new static("Memory [{$device}] is not on a display.");
    }

    public static function invalidSize(int $bytes): static
    {
        return new static("A memory size must be at least 1 byte, and was {$bytes}.");
    }

    public static function needsSize(string|int $device): static
    {
        return new static("Memory [{$device}] needs a size: call size() before register().");
    }

    public static function takesNoSize(string|int $device): static
    {
        return new static("Memory [{$device}] has its display's size: it takes none.");
    }

    public static function couldNotOpen(string|int $device, string $reason): static
    {
        return new static("Memory [{$device}] could not be opened: {$reason}.");
    }

    public static function couldNotPresent(string|int $device, string $reason): static
    {
        return new static("Display [{$device}] did not take the picture: {$reason}.");
    }

    public static function rectangleOutsideDisplay(int $x, int $y, int $width, int $height): static
    {
        return new static("The rectangle {$width}×{$height} at ({$x}, {$y}) is not on the display.");
    }
}
