<?php

use GeneralPurposeIO\Contracts\Memory\MemoryException;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transaction;
use GeneralPurposeIO\Core\Providers\ScrapyardIOServiceProvider;
use GeneralPurposeIO\Memory\MemoryManager;
use GeneralPurposeIO\Memory\MemoryServiceProvider;
use ScrapyardIO\Tests\Fixtures\FakeMemoryDriver;
use Voyager\Config\Repository;
use Voyager\Contracts\Core\FrameworkCore;
use Voyager\Vessel\ControlPanel;

function memoryManager(string $default): MemoryManager
{
    $app = new ControlPanel;
    $app->registerInstance('config', new Repository(['gpio' => ['memory' => ['default' => $default]]]));

    return (new MemoryManager($app))->extend('fake', fn () => new FakeMemoryDriver);
}

it('lends a region a transaction can send from and read into, until it is disconnected', function (): void {
    $memory = memoryManager('fake')->driver();
    $region = $memory->connectTo('frames')->size(4096)->register()->region('frames');
    $lender = $memory->connections->get('frames');

    $transaction = (new Transaction)->writeFrom($region->address, $region->length)->readInto($region->address, $region->length);
    expect($transaction->addressesMemory())->toBeTrue()->and($region->length)->toBe(4096);

    $memory->disconnect('frames');

    expect(fn () => $lender->region())->toThrow(MemoryException::class, 'was released')
        ->and(fn () => $memory->region('frames'))->toThrow(MemoryException::class, 'is not connected')
        ->and($memory->connectTo('frames')->size(64)->register()->region('frames')->length)->toBe(64);
});

it('refuses a second connection, a missing size, and a scanout of memory on no display', function (): void {
    $memory = memoryManager('fake')->driver();
    $memory->connectTo('frames')->size(4096)->register();

    expect(fn () => $memory->connectTo('frames'))->toThrow(MemoryException::class, 'already connected')
        ->and(fn () => $memory->connectTo('other')->size(0))->toThrow(MemoryException::class, 'at least 1 byte')
        ->and(fn () => $memory->connectTo('other')->register())->toThrow(MemoryException::class, 'needs a size')
        ->and(fn () => $memory->scanout('frames'))->toThrow(MemoryException::class, 'not on a display');
});

it('falls back to the none driver, which refuses every device', function (): void {
    expect(fn () => memoryManager('none')->driver()->connectTo('SPI-1'))->toThrow(MemoryException::class, 'No memory driver is configured');
});

it('binds gpio.memory, and is aggregated by the ScrapyardIO provider', function (): void {
    $app = $this->createMock(FrameworkCore::class);
    $app->expects($this->once())->method('registerSingleton')->with('gpio.memory');
    $app->expects($this->once())->method('alias')->with('gpio.memory', MemoryManager::class);
    (new MemoryServiceProvider($app))->register();

    expect((new ReflectionProperty(ScrapyardIOServiceProvider::class, 'providers'))->getDefaultValue())->toContain(MemoryServiceProvider::class);
});
