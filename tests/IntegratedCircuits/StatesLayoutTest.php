<?php

use GeneralPurposeIO\Contracts\IntegratedCircuits\DisplayPanel;
use GeneralPurposeIO\Contracts\IntegratedCircuits\PanelLayout;
use GeneralPurposeIO\Contracts\IntegratedCircuits\StatesLayout;

it('declares a panel that says how its pixels are packed', function () {
    $method = new ReflectionMethod(StatesLayout::class, 'layout');

    expect(is_subclass_of(StatesLayout::class, DisplayPanel::class))->toBeTrue()
        ->and($method->getNumberOfParameters())->toBe(0)
        ->and((string) $method->getReturnType())->toBe(PanelLayout::class);
});
