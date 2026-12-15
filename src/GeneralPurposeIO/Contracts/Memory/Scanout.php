<?php

namespace GeneralPurposeIO\Contracts\Memory;

/** Memory a display shows: rows of pixels, each row pitch() bytes after the one above it. */
interface Scanout extends LendsMemory
{
    public function width(): int;

    public function height(): int;

    /** Bytes from one row's start to the next's. */
    public function pitch(): int;

    /** The pixel format as DRM's four-character code, its first character in the lowest byte. */
    public function fourcc(): int;

    /**
     * Shows what was written. A display that reads its memory by itself has nothing to do here.
     *
     * @param  list<array{0: int, 1: int, 2: int, 3: int}>  $rectangles  what changed, each [x, y, width, height]; none means all of it
     *
     * @throws MemoryException when a rectangle is not on the display, or the display refuses
     */
    public function present(array $rectangles = []): void;
}
