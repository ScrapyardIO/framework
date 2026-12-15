<?php

namespace GeneralPurposeIO\Contracts\UART;

use Voyager\Contracts\Signals\NamedSignal;

/**
 * One chunk of bytes from one port. Mailed as gpio.uart.<device>; crosses a worker or Redis wire through
 * toData()/fromData(), with the bytes base64-encoded so a JSON wire carries any byte.
 */
class UARTReceived implements NamedSignal
{
    /**
     * @param int|float $timestamp CLOCK_MONOTONIC ns when the bytes were collected; a float on a 32-bit PHP, as hrtime(true)
     *                             is, since an int there holds 2.1 seconds
     * @param int $seqno per port, from 1: a gap is a lost chunk
     */
    public function __construct(
        public readonly string $device,
        public readonly string $bytes,
        public readonly int|float $timestamp,
        public readonly int $seqno,
    ) {}

    public function name(): string
    {
        return "gpio.uart.{$this->device}";
    }

    public function uuid(): string
    {
        $timestamp = is_float($this->timestamp) ? sprintf('%.0f', $this->timestamp) : $this->timestamp;

        return "{$this->name()}.{$timestamp}.{$this->seqno}";
    }

    public function toData(): array
    {
        return [...get_object_vars($this), 'bytes' => base64_encode($this->bytes)];
    }

    public static function fromData(array $data): static
    {
        return new static(...[...$data, 'bytes' => base64_decode($data['bytes'])]);
    }
}
