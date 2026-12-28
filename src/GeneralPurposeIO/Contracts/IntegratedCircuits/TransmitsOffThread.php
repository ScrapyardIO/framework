<?php

namespace GeneralPurposeIO\Contracts\IntegratedCircuits;

use Voyager\Contracts\IOPools\Promise;

/**
 * A panel that can take its pixel bytes from memory while the calling thread goes on: transmitFrom(), queued on the
 * panel's bus and carried out by a worker. A panel says whether it can as it is connected, since a chip that can on
 * one bus may not on another.
 */
interface TransmitsOffThread extends TransmitsFromMemory
{
    /** Whether the panel, as it is connected, can be sent pixels off the calling thread. */
    public function transmitsOffThread(): bool;

    /**
     * transmitFrom(), off the calling thread. The promise settles with null once the panel has the bytes, and
     * rejects with what transmitFrom() would have thrown from the bus. What is wrong with the rectangle or the byte
     * count is thrown here, before anything is queued. The memory must stay valid until the promise settles.
     *
     * @param  list<array{0: int, 1: int}>  $spans  [address, length] pairs
     * @return Promise<null>
     *
     * @throws CircuitException when the panel cannot be sent pixels off the calling thread as it is connected
     */
    public function transmitFromOffThread(int $origin_x, int $origin_y, array $spans, ?int $frame_width = null, ?int $frame_height = null): Promise;
}
