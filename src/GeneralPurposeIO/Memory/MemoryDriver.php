<?php

namespace GeneralPurposeIO\Memory;

use GeneralPurposeIO\Contracts\Memory\LendsMemory;
use GeneralPurposeIO\Contracts\Memory\MemoryException;
use GeneralPurposeIO\Contracts\Memory\MemoryRegion;
use GeneralPurposeIO\Contracts\Memory\Scanout;
use Voyager\NutsAndBolts\Collection;

/** One kind of memory, opened by name and lent by address until it is disconnected. */
abstract class MemoryDriver
{
    /** @var Collection<string|int, LendsMemory> */
    public readonly Collection $connections;

    public function __construct()
    {
        $this->connections = new Collection;
    }

    /**
     * @param  int|null  $size  bytes, when the factory was given a size
     *
     * @throws MemoryException
     */
    abstract protected function open(string|int $device, ?int $size): LendsMemory;

    /** @throws MemoryException */
    public function connectTo(string|int $device): MemoryFactory
    {
        if ($this->connections->has($device)) {
            throw MemoryException::alreadyConnected($device);
        }

        return new MemoryFactory($device, $this);
    }

    /** Wire-internal: what MemoryFactory::register() calls. */
    public function register(string|int $device, ?int $size = null): static
    {
        if ($this->connections->has($device)) {
            throw MemoryException::alreadyConnected($device);
        }

        $this->connections->put($device, $this->open($device, $size));

        return $this;
    }

    /** @throws MemoryException when it is not connected, or was released */
    public function region(string|int $device): MemoryRegion
    {
        return $this->lender($device)->region();
    }

    /** @throws MemoryException when it is not connected, or is not on a display */
    public function scanout(string|int $device): Scanout
    {
        $lender = $this->lender($device);

        return $lender instanceof Scanout ? $lender : throw MemoryException::notAScanout($device);
    }

    /** Releases the memory. connectTo() can open it again. */
    public function disconnect(string|int $device): void
    {
        $lender = $this->connections->pull($device);
        $lender?->release();
    }

    private function lender(string|int $device): LendsMemory
    {
        return $this->connections->get($device) ?? throw MemoryException::notConnected($device);
    }
}
