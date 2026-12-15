<?php

namespace GeneralPurposeIO\NutsAndBolts;

use GeneralPurposeIO\Contracts\Core\GPIOLevelException;
use GeneralPurposeIO\Contracts\NutsAndBolts\GPIOTransport;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transaction;
use GeneralPurposeIO\Contracts\NutsAndBolts\TransactionOutcome;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transacts;

/** Runs a transaction on any SPI or I2C bus, so a chip package never asks which bus it was given. */
final class TransactionRunner
{
    /** @throws GPIOLevelException the protocol's own subclass, before anything is sent, when this bus cannot perform a segment */
    public static function run(GPIOTransport $bus, Transaction $transaction): TransactionOutcome
    {
        return $bus instanceof Transacts ? $bus->transact($transaction) : TransactionReplay::on($bus, $transaction);
    }
}
