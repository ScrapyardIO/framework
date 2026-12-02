<?php

namespace GeneralPurposeIO\Contracts\IntegratedCircuits;

/**
 * A panel that takes its pixel bytes from memory as well as from an array.
 * transmitFrom() is transmit() with the bytes read at addresses in this
 * process instead of handed over as a list: the chip frames them for its own
 * connection, and no PHP string or array ever holds them.
 */
interface TransmitsFromMemory extends DisplayPanel
{
    /**
     * The bytes at $spans, in order, packed per the chip's format, into the
     * rectangle at (origin_x, origin_y). Null width or height means the whole
     * panel. The memory must stay valid until this returns.
     *
     * @param  list<array{0: int, 1: int}>  $spans  [address, length] pairs
     *
     * @throws CircuitException when the chip's connection cannot send from memory
     */
    public function transmitFrom(int $origin_x, int $origin_y, array $spans, ?int $frame_width = null, ?int $frame_height = null): void;
}
