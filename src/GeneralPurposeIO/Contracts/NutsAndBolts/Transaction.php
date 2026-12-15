<?php

namespace GeneralPurposeIO\Contracts\NutsAndBolts;

use GeneralPurposeIO\Contracts\Digital\DigitalOutTransport;

/**
 * One conversation with a chip, as a list of segments built by chaining. It holds strings, integers and lines, and
 * no bus. SPI holds chip select from the first segment to the last; I2C sends consecutive writes as one message and
 * starts a read after a write with a repeated START. Addresses are trusted: each must hold its length in readable
 * or writable bytes of this process until the transaction has run.
 */
final class Transaction
{
    /** @var list<TransactionSegment> */
    private array $segments = [];

    /** Sends bytes PHP wrote. */
    public function write(string $bytes): static
    {
        return $this->add(new TransactionSegment(SegmentKind::WRITE, $this->length(SegmentKind::WRITE, strlen($bytes)), $bytes));
    }

    /** Sends $length bytes read at $address. */
    public function writeFrom(int $address, int $length): static
    {
        return $this->add(new TransactionSegment(
            SegmentKind::WRITE_FROM,
            $this->length(SegmentKind::WRITE_FROM, $length),
            from: $this->address(SegmentKind::WRITE_FROM, $address),
        ));
    }

    /** Takes $length bytes in; the outcome carries them as one string. */
    public function read(int $length): static
    {
        return $this->add(new TransactionSegment(SegmentKind::READ, $this->length(SegmentKind::READ, $length)));
    }

    /** Takes $length bytes in and stores them at $address. */
    public function readInto(int $address, int $length): static
    {
        return $this->add(new TransactionSegment(
            SegmentKind::READ_INTO,
            $this->length(SegmentKind::READ_INTO, $length),
            into: $this->address(SegmentKind::READ_INTO, $address),
        ));
    }

    /** SPI full duplex: sends $bytes; the outcome carries what came in meanwhile. */
    public function exchange(string $bytes): static
    {
        return $this->add(new TransactionSegment(SegmentKind::EXCHANGE, $this->length(SegmentKind::EXCHANGE, strlen($bytes)), $bytes));
    }

    /** SPI full duplex: sends $length bytes read at $from and stores what came in meanwhile at $into. */
    public function exchangeInto(int $from, int $into, int $length): static
    {
        return $this->add(new TransactionSegment(
            SegmentKind::EXCHANGE_INTO,
            $this->length(SegmentKind::EXCHANGE_INTO, $length),
            from: $this->address(SegmentKind::EXCHANGE_INTO, $from),
            into: $this->address(SegmentKind::EXCHANGE_INTO, $into),
        ));
    }

    /** Sets a pin at this point of the conversation. */
    public function line(DigitalOutTransport $line, bool $level): static
    {
        return $this->add(new TransactionSegment(SegmentKind::LINE, line: $line, level: $level));
    }

    /** Pauses at this point of the conversation. */
    public function wait(int $microseconds): static
    {
        if ($microseconds < 1) {
            throw GPIOException::invalidWait($microseconds);
        }

        return $this->add(new TransactionSegment(SegmentKind::WAIT, microseconds: $microseconds));
    }

    /** SPI: chip select up, then down. I2C: STOP, then START. */
    public function release(): static
    {
        return $this->add(new TransactionSegment(SegmentKind::RELEASE));
    }

    /** @return list<TransactionSegment> */
    public function segments(): array
    {
        return $this->segments;
    }

    public function isEmpty(): bool
    {
        return $this->segments === [];
    }

    /** Whether it sets a pin: such a transaction stays in the interpreter that holds the line. */
    public function movesLines(): bool
    {
        return array_any($this->segments, fn (TransactionSegment $segment): bool => $segment->kind === SegmentKind::LINE);
    }

    /** Whether it names memory by address: such a transaction stays in the process that owns the memory. */
    public function addressesMemory(): bool
    {
        return array_any($this->segments, fn (TransactionSegment $segment): bool => $segment->kind->addresses());
    }

    private function add(TransactionSegment $segment): static
    {
        $this->segments[] = $segment;

        return $this;
    }

    private function length(SegmentKind $kind, int $length): int
    {
        return $length > 0 ? $length : throw GPIOException::emptySegment($kind, $length);
    }

    private function address(SegmentKind $kind, int $address): int
    {
        return $address !== 0 ? $address : throw GPIOException::nullAddress($kind);
    }
}
