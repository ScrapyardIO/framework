<?php

use GeneralPurposeIO\Contracts\UART\UARTException;
use ScrapyardIO\Tests\Fixtures\RecordingMailHandler;
use Voyager\IOPools\Resources\WakeSource;

it('wakes whoever waits on the port, who takes its bytes, and mails nothing', function () {
    $mail = new RecordingMailHandler;
    $loop = testLoop($mail);
    $port = uartPort($loop);
    $driver = new class($port) extends WakeSource {
        public string $bytes = '';

        public function __construct(private $port) {}

        public function wakes(): array
        {
            return $this->port->wakes();
        }

        public function woke(array $fired): void
        {
            $this->bytes .= $this->port->pollBytes();
        }
    };

    $loop->resource('driver', $driver);
    $loop->at(0.005, fn () => fwrite($port->wire, "\$GNGGA\r\n"));
    $loop->at(0.015, fn () => fwrite($port->wire, "\$GNRMC\r\n"));
    runUntil($loop, fn (): bool => str_ends_with($driver->bytes, "\$GNRMC\r\n"), fn () => $loop->forget('driver'));

    expect($driver->bytes)->toBe("\$GNGGA\r\n\$GNRMC\r\n")
        ->and($mail->events)->toBe([]);
});

it('has no wakes when sampled, and none once closed', function () {
    $port = uartPort(testLoop());
    $port->sample_every = 0.01;
    $sampled = $port->wakes();
    $port->close();

    expect($sampled)->toBe([])
        ->and(fn () => $port->wakes())->toThrow(UARTException::class, 'is closed');
});
