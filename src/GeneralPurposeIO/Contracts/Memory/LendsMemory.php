<?php

namespace GeneralPurposeIO\Contracts\Memory;

interface LendsMemory
{
    /** @throws MemoryException once it is released */
    public function region(): MemoryRegion;

    /** Takes the memory back: its address is no longer valid. A second call does nothing. */
    public function release(): void;
}
