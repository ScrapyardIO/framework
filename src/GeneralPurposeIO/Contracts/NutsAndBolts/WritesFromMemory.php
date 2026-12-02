<?php

namespace GeneralPurposeIO\Contracts\NutsAndBolts;

use GeneralPurposeIO\Contracts\Core\GPIOLevelException;

/**
 * A bus that sends bytes it reads at addresses in this process, with no copy into PHP. The spans go out in
 * order as one write to the slave. Addresses are trusted: each must hold its length in readable bytes until
 * writeFrom() returns.
 */
interface WritesFromMemory
{
    /**
     * @param  list<array{int, int}>  $spans  [address, length] each
     * @return int bytes written; -1 when the bus refused the write
     *
     * @throws GPIOLevelException the protocol's own subclass, when this bus cannot send from memory as it is configured
     */
    public function writeFrom(array $spans): int;
}
