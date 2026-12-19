<?php

use GeneralPurposeIO\Contracts\Digital\DigitalIOException;
use GeneralPurposeIO\Contracts\Digital\SignalEdge;
use ScrapyardIO\Tests\Fixtures\RecordingMailHandler;
use Voyager\IOPools\Resources\WakeSource;

it('wakes whoever waits on the pin, who reads its edges, and mails nothing', function () {
    $mail = new RecordingMailHandler;
    $loop = testLoop($mail);
    $pin = socketPin($loop);
    $driver = new class($pin) extends WakeSource {
        public array $edges = [];

        public function __construct(private $pin) {}

        public function wakes(): array
        {
            return $this->pin->wakes();
        }

        public function woke(array $fired): void
        {
            array_push($this->edges, ...$this->pin->pollEdges(true, true));
        }
    };

    $loop->resource('driver', $driver);
    $loop->at(0.005, fn () => $pin->emit('rf'));
    runUntil($loop, fn (): bool => count($driver->edges) >= 2, fn () => $loop->forget('driver'));

    expect(array_map(fn ($edge) => $edge->edge, $driver->edges))->toBe([SignalEdge::RISING, SignalEdge::FALLING])
        ->and($mail->events)->toBe([]);
});

it('has no wakes once closed', function () {
    $pin = socketPin(testLoop());
    $pin->close();

    expect(fn () => $pin->wakes())->toThrow(DigitalIOException::class, 'is closed');
});
