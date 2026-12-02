<?php

namespace GeneralPurposeIO\Contracts\I2C;

use GeneralPurposeIO\Contracts\NutsAndBolts\BusJob;
use Voyager\Contracts\IOPools\Promise;

/** A slave's calls off the calling thread: each promise settles with what the blocking call returns or throws. */
interface OffloadedI2C
{
    /** @return Promise<int> */
    public function write(array|string $data): Promise;

    /** @return Promise<array|false> */
    public function read(int $len): Promise;

    /** @return Promise<array|false> */
    public function writeRead(array|string $bytes_to_write, int $bytes_to_read): Promise;

    /** @return Promise<array|false> */
    public function bulkWrite(array|string $messages): Promise;

    /**
     * Sends spans of this process's memory, as WritesFromMemory::writeFrom() does. The job checks where it runs:
     * on a worker in another process it rejects without touching the bus, so the pool must run its workers as threads.
     *
     * @param  list<array{int, int}>  $spans  [address, length] each
     * @return Promise<int>
     */
    public function writeFrom(array $spans): Promise;

    /**
     * Sends the lead and then spans of this process's memory as one write, as WritesLeadFromMemory::writeLeadFrom()
     * does, with writeFrom()'s check of where the job runs.
     *
     * @param  list<array{int, int}>  $spans  [address, length] each
     * @return Promise<int>
     */
    public function writeLeadFrom(array|string $lead, array $spans): Promise;

    /** @return Promise<mixed> */
    public function run(BusJob $job): Promise;
}
