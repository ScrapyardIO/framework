<?php

namespace GeneralPurposeIO\Memory;

use Voyager\Contracts\Vessel\TheServiceContainer;
use Voyager\NutsAndBolts\ServiceProvider;

class MemoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->registerSingleton('gpio.memory', fn (TheServiceContainer $app) => new MemoryManager($app));
        $this->app->alias('gpio.memory', MemoryManager::class);
    }
}
