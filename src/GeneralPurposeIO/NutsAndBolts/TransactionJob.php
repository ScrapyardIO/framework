<?php

namespace GeneralPurposeIO\NutsAndBolts;

use GeneralPurposeIO\Contracts\Core\GPIOLevelException;
use GeneralPurposeIO\Contracts\NutsAndBolts\BusJob;
use GeneralPurposeIO\Contracts\NutsAndBolts\GPIOTransport;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transaction;
use GeneralPurposeIO\Contracts\NutsAndBolts\TransactionOutcome;

/** A transaction for via()->run(). One that names memory checks, where it runs, that it is still in the process that owns it. */
final class TransactionJob implements BusJob
{
    public function __construct(
        public readonly Transaction $transaction,
        public readonly int $owner,
    ) {}

    /** A job for a transaction whose addresses are in the calling process's memory. */
    public static function here(Transaction $transaction): static
    {
        return new static($transaction, (int) getmypid());
    }

    public function run(GPIOTransport $bus): TransactionOutcome
    {
        $worker = (int) getmypid();

        if ($worker !== $this->owner && $this->transaction->addressesMemory()) {
            throw GPIOLevelException::memoryInAnotherProcess($this->owner, $worker);
        }

        return TransactionRunner::run($bus, $this->transaction);
    }
}
