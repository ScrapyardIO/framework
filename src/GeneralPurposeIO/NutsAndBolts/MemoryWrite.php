<?php

namespace GeneralPurposeIO\NutsAndBolts;

use GeneralPurposeIO\Contracts\Core\GPIOLevelException;
use GeneralPurposeIO\Contracts\I2C\WritesLeadFromMemory;
use GeneralPurposeIO\Contracts\NutsAndBolts\BusJob;
use GeneralPurposeIO\Contracts\NutsAndBolts\GPIOTransport;
use GeneralPurposeIO\Contracts\NutsAndBolts\WritesFromMemory;

/**
 * A send from memory as a job: the spans, the lead that goes before them when there is one, and the id of the
 * process whose memory they address. Where it runs, it checks that it is still in that process before it touches
 * the bus, since a pool's name does not say whether its workers share this process's memory.
 */
class MemoryWrite implements BusJob
{
    /**
     * @param  list<array{int, int}>  $spans  [address, length] each
     * @param  class-string<GPIOLevelException>  $exception  the protocol's exception, so a refusal names the protocol
     * @param  ?string  $lead  bytes sent before the spans in the same write (WritesLeadFromMemory); null for none (WritesFromMemory)
     */
    public function __construct(
        public readonly array $spans,
        public readonly int $owner,
        public readonly string $exception,
        public readonly ?string $lead = null,
    ) {}

    /** A job for spans in the calling process's memory. */
    public static function here(array $spans, string $exception, ?string $lead = null): static
    {
        return new static($spans, (int) getmypid(), $exception, $lead);
    }

    public function run(GPIOTransport $bus): int
    {
        $worker = (int) getmypid();

        if ($worker !== $this->owner) {
            throw ($this->exception)::memoryInAnotherProcess($this->owner, $worker);
        }

        if (is_null($this->lead)) {
            if (! $bus instanceof WritesFromMemory) {
                throw ($this->exception)::cannotWriteFromMemory($bus::class, WritesFromMemory::class);
            }

            return $bus->writeFrom($this->spans);
        }

        if (! $bus instanceof WritesLeadFromMemory) {
            throw ($this->exception)::cannotWriteFromMemory($bus::class, WritesLeadFromMemory::class);
        }

        return $bus->writeLeadFrom($this->lead, $this->spans);
    }
}
