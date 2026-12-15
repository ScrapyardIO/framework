<?php

namespace GeneralPurposeIO\Contracts\IntegratedCircuits;

/**
 * A pixel panel that can be drawn on. transmit() writes packed bytes into
 * panel RAM; without WindowAddressable the origin and size are the whole
 * panel every time. Children: WindowAddressable (and its child
 * PipeablePanel), TransmitsFromMemory (the same rectangle from spans of
 * memory), StatesLayout (how the bytes are packed), RefreshesOnCommand,
 * Switchable.
 */
interface DisplayPanel extends IntegratedCircuit
{
    public function width(): int;

    public function height(): int;

    /**
     * Bytes packed in the panel's layout into the rectangle at (origin_x, origin_y).
     * Null width or height means the whole panel.
     *
     * @param  list<int>  $raw_data
     */
    public function transmit(int $origin_x, int $origin_y, array $raw_data, ?int $frame_width = null, ?int $frame_height = null): void;
}
