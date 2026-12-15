<?php

namespace GeneralPurposeIO\Contracts\Digital;

/** An input whose own driver can ignore a contact's bounce, so a press is one edge. */
interface DebouncesEdges
{
    /**
     * A level counts once it has held for $microseconds; 0 reports every edge again.
     *
     * @throws DigitalIOException when the line refuses the period
     */
    public function debounce(int $microseconds): static;
}
