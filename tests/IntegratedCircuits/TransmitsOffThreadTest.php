<?php

use GeneralPurposeIO\Contracts\IntegratedCircuits\TransmitsFromMemory;
use GeneralPurposeIO\Contracts\IntegratedCircuits\TransmitsOffThread;
use Voyager\Contracts\IOPools\Promise;

it('declares a panel that says whether it can, and answers a send off the thread with a promise', function () {
    $method = new ReflectionMethod(TransmitsOffThread::class, 'transmitFromOffThread');
    $blocking = new ReflectionMethod(TransmitsFromMemory::class, 'transmitFrom');
    $types = fn (ReflectionMethod $of) => array_map(fn (ReflectionParameter $p) => [$p->getName(), (string) $p->getType(), $p->isOptional()], $of->getParameters());

    expect(is_subclass_of(TransmitsOffThread::class, TransmitsFromMemory::class))->toBeTrue()
        ->and($types($method))->toBe($types($blocking))
        ->and((string) $method->getReturnType())->toBe(Promise::class)
        ->and((string) (new ReflectionMethod(TransmitsOffThread::class, 'transmitsOffThread'))->getReturnType())->toBe('bool');
});
