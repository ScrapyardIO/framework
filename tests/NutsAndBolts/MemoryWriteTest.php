<?php

use GeneralPurposeIO\Contracts\I2C\I2CException;
use GeneralPurposeIO\Contracts\I2C\WritesLeadFromMemory;
use GeneralPurposeIO\Contracts\NutsAndBolts\GPIOTransport;
use GeneralPurposeIO\Contracts\NutsAndBolts\WritesFromMemory;
use GeneralPurposeIO\Contracts\SPI\SPIException;
use GeneralPurposeIO\NutsAndBolts\MemoryWrite;
use ScrapyardIO\Tests\Fixtures\FakeI2CHandle;
use ScrapyardIO\Tests\Fixtures\FakeI2CTransport;
use ScrapyardIO\Tests\Fixtures\FakeSPIHandle;
use ScrapyardIO\Tests\Fixtures\FakeSPITransport;

beforeEach(function () {
    FakeSPITransport::$log = [];
});

it('sends the spans when it runs in the process that made it', function () {
    $job = MemoryWrite::here([[0x1000, 4], [0x2000, 2]], SPIException::class);

    expect($job->owner)->toBe(getmypid())
        ->and($job->run(new FakeSPITransport(0, new FakeSPIHandle(1))))->toBe(6)
        ->and(FakeSPITransport::$log)->toBe(['1:0:writeFrom:4096+4,8192+2']);
});

it('refuses by name in another process, and the bus sees nothing', function () {
    $job = new MemoryWrite([[0x1000, 4]], getmypid() + 1, SPIException::class);

    expect(fn () => $job->run(new FakeSPITransport(0, new FakeSPIHandle(1))))
        ->toThrow(SPIException::class, 'An address is only readable in the process that owns it')
        ->and(FakeSPITransport::$log)->toBe([]);
});

it('names the protocol whose job it is when it refuses', function () {
    $job = new MemoryWrite([[0x1000, 4]], getmypid() + 1, I2CException::class);

    expect(fn () => $job->run(new FakeSPITransport(0, new FakeSPIHandle(1))))
        ->toThrow(I2CException::class, 'a pool that runs its workers as threads');
});

it('refuses by name a bus that cannot send from memory', function () {
    $bus = new class implements GPIOTransport
    {
        public function close(): void {}

        public function closed(): bool
        {
            return false;
        }
    };

    expect(fn () => MemoryWrite::here([[0x1000, 4]], SPIException::class)->run($bus))
        ->toThrow(SPIException::class, 'does not implement '.WritesFromMemory::class);
});

it('crosses a pipe with its spans and owner intact', function () {
    $job = unserialize(serialize(new MemoryWrite([[0x1000, 4]], 42, SPIException::class)));

    expect($job->spans)->toBe([[0x1000, 4]])
        ->and($job->owner)->toBe(42)
        ->and($job->exception)->toBe(SPIException::class);
});

it('sends the lead and then the spans as one write when it carries a lead', function () {
    FakeI2CTransport::$log = [];
    $job = MemoryWrite::here([[0x1000, 4]], I2CException::class, "\x40");

    expect($job->run(new FakeI2CTransport(0x3C, new FakeI2CHandle(1))))->toBe(5)
        ->and(FakeI2CTransport::$log)->toBe(['1:60:writeLeadFrom:40:4096+4']);
});

it('refuses by name a lead on a bus that sends memory but cannot send a lead before it', function () {
    expect(fn () => MemoryWrite::here([[0x1000, 4]], SPIException::class, "\x40")->run(new FakeSPITransport(0, new FakeSPIHandle(1))))
        ->toThrow(SPIException::class, 'does not implement '.WritesLeadFromMemory::class)
        ->and(FakeSPITransport::$log)->toBe([]);
});

it('refuses a job with a lead in another process before it looks at the bus', function () {
    FakeI2CTransport::$log = [];
    $job = new MemoryWrite([[0x1000, 4]], getmypid() + 1, I2CException::class, "\x40");

    expect(fn () => $job->run(new FakeI2CTransport(0x3C, new FakeI2CHandle(1))))
        ->toThrow(I2CException::class, 'a pool that runs its workers as threads')
        ->and(FakeI2CTransport::$log)->toBe([]);
});
