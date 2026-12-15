<?php

use GeneralPurposeIO\Contracts\NutsAndBolts\Transaction;
use GeneralPurposeIO\Contracts\NutsAndBolts\TransactionOutcome;
use GeneralPurposeIO\Contracts\SPI\SPIException;
use GeneralPurposeIO\NutsAndBolts\TransactionJob;
use GeneralPurposeIO\NutsAndBolts\TransactionRunner;
use ScrapyardIO\Tests\Fixtures\FakeSPIConnectionDriver;
use ScrapyardIO\Tests\Fixtures\FakeSPITransport;
use ScrapyardIO\Tests\Fixtures\InlinePool;
use ScrapyardIO\Tests\Fixtures\LoggedLine;
use Voyager\Contracts\IOPools\Loop;

/** Chip select 0 on bus 1, offloading to $loop when given one. */
function transactingSlave(?Loop $loop = null): FakeSPITransport
{
    $driver = new FakeSPIConnectionDriver;

    if (! is_null($loop)) {
        $driver->resolvesLoopWith(fn (): Loop => $loop)->resolvesPoolsWith(fn (): InlinePool => new InlinePool($loop));
    }

    $driver->connectTo(1)->register();

    return $driver->device(1, 0);
}

beforeEach(function () {
    FakeSPITransport::$log = [];
});

it('sends a panel its command and pixels under one chip select, with the data line moving in between', function () {
    $dc = new LoggedLine(25);
    $pixels = (new Transaction)->line($dc, false)->write("\x2C")->line($dc, true)->writeFrom(0x1000, 115_200);

    expect(TransactionRunner::run(transactingSlave(), $pixels))->toEqual(TransactionOutcome::completed())
        ->and(FakeSPITransport::$log)->toBe([
            '1:0:select', 'pin 25:low', '1:0:write:2c', 'pin 25:high', '1:0:writeFrom:4096+115200', '1:0:deselect',
        ]);
});

it('answers what a chip sent back, one string per read and exchange', function () {
    $outcome = TransactionRunner::run(transactingSlave(), (new Transaction)->write("\xF2")->read(2)->release()->exchange("\x80\x00"));

    expect($outcome->completed)->toBeTrue()
        ->and($outcome->reads)->toBe(["\x00\x00", "\x80\x00"])
        ->and(FakeSPITransport::$log)->toBe([
            '1:0:select', '1:0:write:f2', '1:0:read:2', '1:0:deselect', '1:0:select', '1:0:transfer:8000', '1:0:deselect',
        ]);
});

it('pauses where the transaction says', function () {
    $started = hrtime(true);
    TransactionRunner::run(transactingSlave(), (new Transaction)->write("\x11")->wait(5_000)->write("\x29"));

    expect(hrtime(true) - $started)->toBeGreaterThanOrEqual(5_000_000);
});

it('stops at the segment the bus refuses, and lets chip select go', function () {
    $slave = transactingSlave();
    $slave->refuses = '29';
    $outcome = TransactionRunner::run($slave, (new Transaction)->read(1)->write("\x29")->write("\x2C"));

    expect($outcome)->toEqual(TransactionOutcome::refused(1, ["\x00"]))
        ->and(FakeSPITransport::$log)->toBe(['1:0:select', '1:0:read:1', '1:0:write:29', '1:0:deselect']);
});

it('refuses, before anything is sent, a read into memory this bus has no call for', function () {
    expect(fn () => TransactionRunner::run(transactingSlave(), (new Transaction)->write("\x03")->readInto(0x1000, 64)))
        ->toThrow(SPIException::class, "cannot perform a transaction's readInto()")
        ->and(FakeSPITransport::$log)->toBe([]);
});

it('runs on a worker pool through via(), and refuses one that sets a pin there', function () {
    $slave = transactingSlave(testLoop());

    expect($slave->via()->run(TransactionJob::here((new Transaction)->write("\x01")->read(1)))->wait())
        ->toEqual(TransactionOutcome::completed(["\x00"]))
        ->and(fn () => $slave->via()->run(TransactionJob::here((new Transaction)->line(new LoggedLine(25), true)))->wait())
        ->toThrow(SPIException::class, 'cannot go to a worker pool')
        ->and($slave->via()->write("\x02")->wait())->toBe(1);
});
