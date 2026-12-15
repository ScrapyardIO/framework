<?php

namespace ScrapyardIO\Tests\Fixtures;

use GeneralPurposeIO\Contracts\NutsAndBolts\GPIOTransport;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transaction;
use GeneralPurposeIO\Contracts\NutsAndBolts\TransactionOutcome;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transacts;

/** A bus that carries out whole transactions itself, and keeps each one it was given. */
final class TransactingBus implements GPIOTransport, Transacts
{
    /** @var list<Transaction> */
    public array $given = [];

    public function transact(Transaction $transaction): TransactionOutcome
    {
        $this->given[] = $transaction;

        return TransactionOutcome::completed();
    }

    public function close(): void {}

    public function closed(): bool
    {
        return false;
    }
}
