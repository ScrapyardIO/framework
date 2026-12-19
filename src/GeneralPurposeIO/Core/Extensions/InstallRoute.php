<?php

namespace GeneralPurposeIO\Core\Extensions;

/**
 * How scrapyard:ext installs the extensions picked. Each value is what --via takes.
 */
enum InstallRoute: string
{
    case INSTALLER = 'installer';
    case PIE = 'pie';
    case PACKAGES = 'packages';

    /**
     * @param  string  $os_family  A PHP_OS_FAMILY value.
     */
    public function label(string $os_family): string
    {
        return match ($this) {
            self::INSTALLER => 'clone and installer',
            self::PIE => 'PIE',
            self::PACKAGES => $os_family === 'Darwin' ? 'Homebrew' : 'apt',
        };
    }

    /**
     * @param  string  $os_family  A PHP_OS_FAMILY value.
     */
    public function description(string $os_family): string
    {
        return match ($this) {
            self::INSTALLER => "clones each extension at its newest v0.12 release and runs its own install script for this PHP",
            self::PIE => 'builds each extension from Packagist with PIE, the PHP Foundation\'s installer',
            self::PACKAGES => $os_family === 'Darwin'
                ? 'installs ready-built bottles from the php-io-extensions/tap Homebrew tap'
                : 'installs ready-built packages from the signed php-io-extensions apt repository',
        };
    }
}
