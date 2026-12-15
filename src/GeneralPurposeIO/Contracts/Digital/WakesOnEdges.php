<?php

namespace GeneralPurposeIO\Contracts\Digital;

use Voyager\Contracts\IOPools\Wake;

/** An input something else on the loop can wait on, without the pin mailing its edges. */
interface WakesOnEdges
{
    /**
     * What turns ready when the pin has an edge. Whoever waits on these reads the edges with
     * pollEdges(), or the wakes fire again at once.
     *
     * @return list<Wake> none when the pin is sampled and has nothing to wait on
     */
    public function wakes(): array;
}
