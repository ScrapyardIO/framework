<?php

namespace GeneralPurposeIO\Contracts\UART;

use Voyager\Contracts\IOPools\Wake;

/** A port something else on the loop can wait on, without the port mailing its chunks. */
interface WakesOnBytes
{
    /**
     * What turns ready when bytes arrive. Whoever waits on these takes the bytes with
     * pollBytes(), or the wakes fire again at once.
     *
     * @return list<Wake> none when the port is sampled and has nothing to wait on
     */
    public function wakes(): array;
}
