<?php

namespace GeneralPurposeIO\Memory;

use GeneralPurposeIO\Contracts\Memory\MemoryException;

final class MemoryFactory
{
    private ?int $size = null;

    public function __construct(
        public readonly string|int $device,
        private readonly MemoryDriver $driver,
    ) {}

    /** @throws MemoryException for a size below 1 byte */
    public function size(int $bytes): static
    {
        $this->size = $bytes > 0 ? $bytes : throw MemoryException::invalidSize($bytes);

        return $this;
    }

    /** @throws MemoryException when the memory cannot be opened */
    public function register(): MemoryDriver
    {
        return $this->driver->register($this->device, $this->size);
    }
}
