<?php

namespace GeneralPurposeIO\Contracts\NutsAndBolts;

use GeneralPurposeIO\Contracts\Core\GPIOLevelException;

/** A bus that carries out a whole Transaction itself. */
interface Transacts
{
    /** @throws GPIOLevelException the protocol's own subclass, before anything is sent, when a segment cannot be performed here */
    public function transact(Transaction $transaction): TransactionOutcome;
}
