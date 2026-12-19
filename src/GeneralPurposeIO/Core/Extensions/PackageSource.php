<?php

namespace GeneralPurposeIO\Core\Extensions;

/**
 * Where the ready-built extensions come from: the php-io-extensions apt repository on Debian and Ubuntu, and its
 * Homebrew tap on macOS.
 */
enum PackageSource: string
{
    case APT_URL = 'https://php-io-extensions.github.io/apt';
    case APT_KEY_URL = 'https://php-io-extensions.github.io/apt/key.gpg';
    case APT_KEYRING = '/etc/apt/keyrings/php-io-extensions.gpg';
    case APT_LIST = '/etc/apt/sources.list.d/php-io-extensions.list';
    case BREW_TAP = 'php-io-extensions/tap';
    case BREW_PHP_TAP = 'shivammathur/php';

    /** The repository's line for apt, for a release codename. */
    public static function aptLine(string $codename): string
    {
        return 'deb [signed-by='.self::APT_KEYRING->value.'] '.self::APT_URL->value." {$codename} main\n";
    }
}
