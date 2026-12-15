<?php

use GeneralPurposeIO\Contracts\Core\GPIOLevelException;
use GeneralPurposeIO\Contracts\I2C\I2CException;
use GeneralPurposeIO\Contracts\NutsAndBolts\GPIOException;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transaction;
use GeneralPurposeIO\NutsAndBolts\I2CMessages;
use GeneralPurposeIO\NutsAndBolts\TransactionJob;
use GeneralPurposeIO\NutsAndBolts\TransactionRunner;
use ScrapyardIO\Tests\Fixtures\FakeDigitalOutputTransport;
use ScrapyardIO\Tests\Fixtures\TransactingBus;

it('hands the whole transaction to a bus that transacts', function () {
    $bus = new TransactingBus;
    $transaction = (new Transaction)->write("\x00")->read(1);

    expect(TransactionRunner::run($bus, $transaction)->completed)->toBeTrue()
        ->and(TransactionJob::here($transaction)->run($bus)->completed)->toBeTrue()
        ->and($bus->given)->toBe([$transaction, $transaction]);
});

it('refuses a segment that moves nothing, and an address that is no memory', function () {
    expect(fn () => (new Transaction)->write(''))->toThrow(GPIOException::class, "write() moves at least 1 byte")
        ->and(fn () => (new Transaction)->read(0))->toThrow(GPIOException::class, 'read() moves at least 1 byte')
        ->and(fn () => (new Transaction)->writeFrom(0, 4))->toThrow(GPIOException::class, 'address 0')
        ->and(fn () => (new Transaction)->exchangeInto(0x1000, 0, 4))->toThrow(GPIOException::class, 'address 0')
        ->and(fn () => (new Transaction)->wait(0))->toThrow(GPIOException::class, 'at least 1 microsecond');
});

it('refuses a UART: a stream has no conversations', function () {
    expect(fn () => TransactionRunner::run(uartPort(), (new Transaction)->write('AT')))
        ->toThrow(GPIOException::class, 'only SPI and I2C');
});

it('keeps a transaction that names memory in the process that owns it', function () {
    $bus = new TransactingBus;
    $from_memory = new TransactionJob((new Transaction)->writeFrom(0x1000, 4), getmypid() + 1);
    $from_php = new TransactionJob((new Transaction)->write("\x01"), getmypid() + 1);

    expect(fn () => $from_memory->run($bus))->toThrow(GPIOLevelException::class, 'only readable in the process that owns it')
        ->and($bus->given)->toBe([])
        ->and($from_php->run($bus)->completed)->toBeTrue();
});

it('cuts a transaction into I2C messages: joined writes, joined reads, a group per START to STOP', function () {
    $line = new FakeDigitalOutputTransport(4);
    $steps = I2CMessages::of(
        (new Transaction)->write("\x40")->writeFrom(0x1000, 100)->read(2)->readInto(0x2000, 4)
            ->release()->write("\x01")->wait(50)->write("\x02")->line($line, true)->read(1),
        'bus',
    );

    expect(array_keys($steps))->toBe([0, 5, 6, 7, 8, 9])
        ->and(array_map(fn ($message) => [$message->reads, $message->length(), array_keys($message->segments)], $steps[0]))
        ->toBe([[false, 101, [0, 1]], [true, 6, [2, 3]]])
        ->and($steps[5])->toHaveCount(1)
        ->and($steps[6]->microseconds)->toBe(50)
        ->and($steps[8]->line)->toBe($line);
});

it('refuses what I2C cannot say: full duplex, and a message past its limit', function () {
    expect(fn () => I2CMessages::of((new Transaction)->exchange("\x00"), 'bus'))->toThrow(I2CException::class, "cannot perform a transaction's exchange()")
        ->and(fn () => I2CMessages::of((new Transaction)->write("\x40")->writeFrom(0x1000, 8192), 'bus'))->toThrow(I2CException::class, '8193 bytes')
        ->and(I2CMessages::of((new Transaction)->write("\x40")->writeFrom(0x1000, 8191), 'bus'))->toHaveCount(1);
});
