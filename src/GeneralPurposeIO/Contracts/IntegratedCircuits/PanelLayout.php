<?php

namespace GeneralPurposeIO\Contracts\IntegratedCircuits;

/** How a panel takes its pixels: what the bytes given to transmit() and transmitFrom() hold. */
enum PanelLayout: string
{
    /** Twelve bits a pixel, two pixels in three bytes: red first, four bits a color. */
    case RGB444_PACKED = 'rgb444-packed';

    /** Sixteen bits a pixel: five red, six green, five blue, the high byte first. */
    case RGB565_HIGH_BYTE_FIRST = 'rgb565-high-byte-first';

    /** Three bytes a pixel, red first, each color in the top six bits of its byte. */
    case RGB666_PADDED = 'rgb666-padded';

    /** Three bytes a pixel: red, then green, then blue, eight bits each. */
    case RGB888 = 'rgb888';

    /** Three bytes a pixel: blue, then green, then red, eight bits each. */
    case BGR888 = 'bgr888';

    /** One bit a pixel: a byte is eight pixels down a column, the top one in the lowest bit, and bytes run along a page of eight rows. */
    case MONO_PAGES = 'mono-pages';
}
