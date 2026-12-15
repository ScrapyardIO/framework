<?php

namespace GeneralPurposeIO\Contracts\IntegratedCircuits;

/** A panel that says how its pixels are laid out, so whoever draws for it can convert to that. */
interface StatesLayout extends DisplayPanel
{
    /** The layout transmit() takes now; a panel whose color mode changes answers the new one. */
    public function layout(): PanelLayout;
}
