<?php

namespace GeneralPurposeIO\Contracts\Core;

use RuntimeException;
use Throwable;
use Voyager\Contracts\IOPools\WorkerPools\RemoteException;

/** Root of every exception this framework throws. Catch one type without naming a protocol. */
class GPIOLevelException extends RuntimeException
{
    public static function invalidProperty(string $name, string $class): static
    {
        return new static("Invalid property [{$name}] on [{$class}]");
    }

    public static function noEventLoop(): static
    {
        return new static('via() needs an event loop. Boot IOPools, or call the blocking method.');
    }

    /** A driver made outside its connection manager has nothing to find a worker pool with. */
    public static function noWorkerPools(): static
    {
        return new static('via() offloads to a worker pool, and this driver has no way to find one: make it through its connection manager.');
    }

    /** A send from memory reached a worker in another process: the addresses it carries mean nothing there. */
    public static function memoryInAnotherProcess(int $owner, int $worker): static
    {
        return new static("An address is only readable in the process that owns it: these spans belong to process {$owner} and reached process {$worker}. Offload a send from memory to a pool that runs its workers as threads.");
    }

    /** The bus a send from memory reached has no way to send from memory. */
    public static function cannotWriteFromMemory(string $transport, string $contract): static
    {
        return new static("[{$transport}] cannot send from memory: it does not implement {$contract}.");
    }

    /** The protocol, or this bus, has no way to perform a transaction's segment. */
    public static function segmentUnsupported(string $segment, string $transport): static
    {
        return new static("[{$transport}] cannot perform a transaction's {$segment}().");
    }

    /** I2C messages this bus's own calls cannot join with a repeated START. */
    public static function messagesUnsupported(string $transport): static
    {
        return new static("[{$transport}] can join one write and one read with a repeated START, the write's own bytes first and memory after them. Put a release() between other messages.");
    }

    /** A pin is requested by one holder, so a worker in another interpreter cannot set it. */
    public static function linesOnWorkerPool(): static
    {
        return new static('A transaction that sets a pin cannot go to a worker pool: the pin is held here. Run it without via().');
    }

    /** One FTDI interface runs one engine: a UART, or MPSSE for I2C, SPI and DigitalIO. */
    public static function ftdiEngineBusy(string $device, string $held, string $wanted): static
    {
        return new static("FTDI device {$device} is open for {$held}: its one engine runs {$held} or {$wanted}, not both. Disconnect it first.");
    }

    /**
     * A pool worker's exception crosses the pipe as a RemoteException naming its class. When that class is one
     * of ours, hand back a fresh one with the same message, so a promise rejects with what the blocking call throws.
     * The RemoteException, worker trace and all, rides along as its previous.
     */
    public static function localize(Throwable $e): Throwable
    {
        if (! $e instanceof RemoteException || ! is_a($e->remote_class, self::class, true)) {
            return $e;
        }

        $prefix = "{$e->remote_class}: ";
        $message = str_starts_with($e->getMessage(), $prefix) ? substr($e->getMessage(), strlen($prefix)) : $e->getMessage();

        return new ($e->remote_class)($message, 0, $e);        // the worker's trace stays reachable as getPrevious()
    }
}
