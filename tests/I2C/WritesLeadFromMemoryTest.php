<?php

use GeneralPurposeIO\Contracts\I2C\WritesLeadFromMemory;

it('declares an I2C bus that sends a lead and then spans read at addresses as one write', function () {
    $method = new ReflectionMethod(WritesLeadFromMemory::class, 'writeLeadFrom');

    expect($method->getNumberOfParameters())->toBe(2)
        ->and((string) $method->getParameters()[0]->getType())->toBe('array|string')
        ->and((string) $method->getParameters()[1]->getType())->toBe('array')
        ->and((string) $method->getReturnType())->toBe('int');
});
