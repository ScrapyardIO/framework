<?php

namespace GeneralPurposeIO\Contracts\NutsAndBolts;

use GeneralPurposeIO\Contracts\Digital\DigitalOutTransport;

/** One step of a Transaction. Only the fields its kind uses are set. */
final readonly class TransactionSegment
{
    public function __construct(
        public SegmentKind $kind,
        /** Bytes on the wire; 0 for a line, a wait and a release. */
        public int $length = 0,
        /** What PHP wrote: write() and exchange(). */
        public string $bytes = '',
        /** Where bytes are sent from: writeFrom() and exchangeInto(). */
        public int $from = 0,
        /** Where bytes are stored: readInto() and exchangeInto(). */
        public int $into = 0,
        public ?DigitalOutTransport $line = null,
        public bool $level = false,
        public int $microseconds = 0,
    ) {}
}
