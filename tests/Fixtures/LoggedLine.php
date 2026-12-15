<?php

namespace ScrapyardIO\Tests\Fixtures;

use GeneralPurposeIO\Digital\DigitalOutputTransport;

/** A pin that writes each level into the fake SPI bus's log, so a test sees it among the bus's own events. */
final class LoggedLine extends DigitalOutputTransport
{
    private bool $level = false;

    public function read(): bool
    {
        return $this->level;
    }

    public function write(bool $state): bool
    {
        $this->ensureOpen();
        $this->level = $state;
        FakeSPITransport::$log[] = "pin {$this->pin}:".($state ? 'high' : 'low');

        return $state;
    }

    protected function release(): void {}
}
