<?php

namespace GeneralPurposeIO\Memory;

use Voyager\NutsAndBolts\Manager;

class MemoryManager extends Manager
{
    public function createNoneDriver(): MemoryDriver
    {
        return new NoneMemoryDriver;
    }

    public function getDefaultDriver(): string
    {
        return $this->config->get('gpio.memory.default', 'none');
    }
}
