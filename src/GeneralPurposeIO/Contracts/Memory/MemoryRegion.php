<?php

namespace GeneralPurposeIO\Contracts\Memory;

/** Memory in this process that an owner lends until it is released: a source for writeFrom(), a target for readInto(). */
final readonly class MemoryRegion
{
    public function __construct(
        public int $address,
        /** Bytes from $address on. */
        public int $length,
        /** A file descriptor another device can import the same memory by; null when it has none. */
        public ?int $descriptor = null,
    ) {}
}
