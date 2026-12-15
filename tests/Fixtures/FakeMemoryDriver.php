<?php

namespace ScrapyardIO\Tests\Fixtures;

use GeneralPurposeIO\Contracts\Memory\LendsMemory;
use GeneralPurposeIO\Contracts\Memory\MemoryException;
use GeneralPurposeIO\Contracts\Memory\MemoryRegion;
use GeneralPurposeIO\Memory\MemoryDriver;

/** Lends a made-up address, for as long as it says it does. */
class FakeMemoryDriver extends MemoryDriver
{
    protected function open(string|int $device, ?int $size): LendsMemory
    {
        $size ??= throw MemoryException::needsSize($device);

        return new class($device, $size) implements LendsMemory
        {
            private bool $released = false;

            public function __construct(private string|int $device, private int $size) {}

            public function region(): MemoryRegion
            {
                return $this->released ? throw MemoryException::released($this->device) : new MemoryRegion(0x7F000000, $this->size);
            }

            public function release(): void
            {
                $this->released = true;
            }
        };
    }
}
