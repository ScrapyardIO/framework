<?php

namespace GeneralPurposeIO\NutsAndBolts;

use GeneralPurposeIO\Contracts\NutsAndBolts\TransactionSegment;

/** One I2C message of a transaction: consecutive writes, or consecutive reads, joined. */
final readonly class I2CMessage
{
    /** @param  non-empty-array<int, TransactionSegment>  $segments  by their position in the transaction */
    public function __construct(
        public bool $reads,
        public array $segments,
    ) {}

    public function length(): int
    {
        return array_sum(array_map(fn (TransactionSegment $segment): int => $segment->length, $this->segments));
    }
}
