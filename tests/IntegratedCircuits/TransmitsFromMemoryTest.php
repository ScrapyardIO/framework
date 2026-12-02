<?php

use GeneralPurposeIO\Contracts\IntegratedCircuits\DisplayPanel;
use GeneralPurposeIO\Contracts\IntegratedCircuits\TransmitsFromMemory;

it('declares a panel that transmits spans of memory into a rectangle, as transmit() takes a list', function () {
    $method = new ReflectionMethod(TransmitsFromMemory::class, 'transmitFrom');
    $types = array_map(fn (ReflectionParameter $p) => [$p->getName(), (string) $p->getType(), $p->isOptional()], $method->getParameters());

    expect(is_subclass_of(TransmitsFromMemory::class, DisplayPanel::class))->toBeTrue()
        ->and($types)->toBe([
            ['origin_x', 'int', false],
            ['origin_y', 'int', false],
            ['spans', 'array', false],
            ['frame_width', '?int', true],
            ['frame_height', '?int', true],
        ])
        ->and((string) $method->getReturnType())->toBe('void');
});

it('keeps every graphics type out of the contracts', function () {
    $found = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2).'/src', FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        if ($file->getExtension() === 'php' && preg_match('/^use\s+\\\\?Surface\\\\/m', file_get_contents($file->getPathname()))) {
            $found[] = $file->getPathname();
        }
    }

    expect($found)->toBe([]);
});
