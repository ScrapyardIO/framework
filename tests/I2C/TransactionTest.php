<?php

use GeneralPurposeIO\Contracts\I2C\I2CException;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transaction;
use GeneralPurposeIO\Contracts\NutsAndBolts\TransactionOutcome;
use GeneralPurposeIO\NutsAndBolts\TransactionJob;
use GeneralPurposeIO\NutsAndBolts\TransactionRunner;
use ScrapyardIO\Tests\Fixtures\FakeI2CConnectionDriver;
use ScrapyardIO\Tests\Fixtures\FakeI2CHandle;
use ScrapyardIO\Tests\Fixtures\FakeI2CTransport;
use ScrapyardIO\Tests\Fixtures\InlinePool;
use ScrapyardIO\Tests\Fixtures\LoggedLine;
use Voyager\Contracts\IOPools\Loop;

beforeEach(function () {
    FakeI2CTransport::$log = [];
    $this->slave = new FakeI2CTransport(0x3C, new FakeI2CHandle(1));
});

it('sends a panel its commands as a message each, then a control byte and its memory as one', function () {
    $outcome = TransactionRunner::run($this->slave, (new Transaction)
        ->write("\x00\xAE")->release()
        ->write("\x00")->write("\xAF")->release()
        ->write("\x40")->writeFrom(0x1000, 512)->writeFrom(0x2000, 512));

    expect($outcome)->toEqual(TransactionOutcome::completed())
        ->and(FakeI2CTransport::$log)->toBe(['1:60:00ae', '1:60:00af', '1:60:writeLeadFrom:40:4096+512,8192+512']);
});

it('reads a register back in one group, cut as it was asked for', function () {
    $outcome = TransactionRunner::run($this->slave, (new Transaction)->write("\x32")->read(2)->read(4));

    expect($outcome->reads)->toBe(["\x00\x00", "\x00\x00\x00\x00"])
        ->and(FakeI2CTransport::$log)->toBe(['1:60:32']);
});

it('names the message a chip did not acknowledge, and sends nothing after it', function () {
    $this->slave->refuses = '00af';
    $outcome = TransactionRunner::run($this->slave, (new Transaction)->write("\x00\xAE")->release()->write("\x00\xAF")->wait(10)->write("\x00\xA4"));

    expect($outcome)->toEqual(TransactionOutcome::refused(2))
        ->and(FakeI2CTransport::$log)->toBe(['1:60:00ae', '1:60:00af']);
});

it('refuses, before anything is sent, messages these calls cannot join', function () {
    expect(fn () => TransactionRunner::run($this->slave, (new Transaction)->write("\x01")->release()->write("\x01")->read(1)->write("\x02")))
        ->toThrow(I2CException::class, 'Put a release() between other messages')
        ->and(fn () => TransactionRunner::run($this->slave, (new Transaction)->writeFrom(0x1000, 4)->read(1)))
        ->toThrow(I2CException::class, 'can join one write and one read')
        ->and(fn () => TransactionRunner::run($this->slave, (new Transaction)->write("\x01")->readInto(0x1000, 4)))
        ->toThrow(I2CException::class, 'readInto()')
        ->and(FakeI2CTransport::$log)->toBe([]);
});

it('runs on a worker pool through via(), and refuses one that sets a pin there', function () {
    $loop = testLoop();
    $driver = new FakeI2CConnectionDriver;
    $driver->resolvesLoopWith(fn (): Loop => $loop)->resolvesPoolsWith(fn (): InlinePool => new InlinePool($loop));
    $driver->connectTo(1)->register();
    $slave = $driver->device(1, 0x3C);

    expect($slave->via()->run(TransactionJob::here((new Transaction)->write("\x01")->read(1)))->wait())
        ->toEqual(TransactionOutcome::completed(["\x00"]))
        ->and(fn () => $slave->via()->run(TransactionJob::here((new Transaction)->line(new LoggedLine(4), true)))->wait())
        ->toThrow(I2CException::class, 'cannot go to a worker pool');
});
