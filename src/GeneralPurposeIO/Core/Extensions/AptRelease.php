<?php

namespace GeneralPurposeIO\Core\Extensions;

/**
 * The releases the php-io-extensions apt repository publishes for, by codename.
 */
enum AptRelease: string
{
    case TRIXIE = 'trixie';
    case NOBLE = 'noble';
    case RESOLUTE = 'resolute';
}
