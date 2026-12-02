<?php

namespace GeneralPurposeIO\Contracts\I2C;

/**
 * An I2C bus that sends, as one write, bytes it is given followed by bytes it reads at addresses in this process,
 * with no copy of the memory into PHP. One write is one START: the lead and the memory reach the slave as one
 * message. Addresses are trusted: each must hold its length in readable bytes until writeLeadFrom() returns.
 */
interface WritesLeadFromMemory
{
    /**
     * @param  array|string  $lead  the bytes that go first, as write() takes its data
     * @param  list<array{int, int}>  $spans  [address, length] each, sent after the lead in order
     * @return int bytes written, lead included; -1 when the bus refused the write
     *
     * @throws I2CException when the lead and the spans together do not fit in one message, or this bus cannot send from memory
     */
    public function writeLeadFrom(array|string $lead, array $spans): int;
}
