<?php

namespace GeneralPurposeIO\Contracts\NutsAndBolts;

/** How a Transaction went. A bus that refused a segment is an outcome, not an exception. */
final readonly class TransactionOutcome
{
    /**
     * @param  int  $failed_at  the position of the segment the bus refused, or of the first one in what it refused as a whole: an I2C message group, an spidev message; -1 for none
     * @param  list<string>  $reads  one string per read() and exchange() that ran, in order
     */
    public function __construct(
        public bool $completed,
        public int $failed_at = -1,
        public array $reads = [],
    ) {}

    /** @param  list<string>  $reads */
    public static function completed(array $reads = []): static
    {
        return new static(true, -1, $reads);
    }

    /** @param  list<string>  $reads  what came in before the refusal */
    public static function refused(int $failed_at, array $reads = []): static
    {
        return new static(false, $failed_at, $reads);
    }
}
