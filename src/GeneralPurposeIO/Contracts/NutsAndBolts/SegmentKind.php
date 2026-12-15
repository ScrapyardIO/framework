<?php

namespace GeneralPurposeIO\Contracts\NutsAndBolts;

/** What one segment of a Transaction does. */
enum SegmentKind: string
{
    case WRITE = 'write';
    case WRITE_FROM = 'writeFrom';
    case READ = 'read';
    case READ_INTO = 'readInto';
    case EXCHANGE = 'exchange';
    case EXCHANGE_INTO = 'exchangeInto';
    case LINE = 'line';
    case WAIT = 'wait';
    case RELEASE = 'release';

    /** Sends bytes and takes none in. */
    public function writes(): bool
    {
        return $this === self::WRITE || $this === self::WRITE_FROM;
    }

    /** Takes bytes in and sends none. */
    public function reads(): bool
    {
        return $this === self::READ || $this === self::READ_INTO;
    }

    /** Clocks bytes both ways at once. */
    public function exchanges(): bool
    {
        return $this === self::EXCHANGE || $this === self::EXCHANGE_INTO;
    }

    /** Names memory by address. */
    public function addresses(): bool
    {
        return $this === self::WRITE_FROM || $this === self::READ_INTO || $this === self::EXCHANGE_INTO;
    }
}
