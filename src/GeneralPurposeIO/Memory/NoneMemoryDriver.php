<?php

namespace GeneralPurposeIO\Memory;

use GeneralPurposeIO\Contracts\Memory\LendsMemory;
use GeneralPurposeIO\Contracts\Memory\MemoryException;

/** The driver an app gets when none is configured: every attempt to connect says so. */
class NoneMemoryDriver extends MemoryDriver
{
    public function connectTo(string|int $device): MemoryFactory
    {
        throw MemoryException::noDriverConfigured();
    }

    protected function open(string|int $device, ?int $size): LendsMemory
    {
        throw MemoryException::noDriverConfigured();
    }
}
