<?php

namespace GeneralPurposeIO\Core\Extensions;

/**
 * The PHP extensions scrapyard:ext installs. Each value is the extension's Packagist package, which is also its
 * repository under github.com.
 */
enum ScrapyardExtension: string
{
    case POSI = 'php-io-extensions/posi';
    case GPIOD = 'php-io-extensions/gpiod';
    case CHARDEV = 'php-io-extensions/chardev';
    case DRM = 'php-io-extensions/drm';
    case FTDI = 'php-io-extensions/ftdi';

    /** The case PHP loads under this name, or null. */
    public static function named(string $extension): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->extension() === strtolower($extension)) {
                return $case;
            }
        }

        return null;
    }

    /** The name PHP loads it under. */
    public function extension(): string
    {
        return strtolower($this->name);
    }

    /** Whether a loaded version is on the ^0.12 line this package and the microscrap packages require. */
    public static function accepts(string $version): bool
    {
        return version_compare($version, '0.12.0', '>=') && version_compare($version, '0.13.0', '<');
    }

    /** The token `pie install` takes: the package and its version line. */
    public function requirement(): string
    {
        return "{$this->value}:^0.12";
    }

    /** The release tags a clone may take: the ^0.12 line. */
    public function tagPattern(): string
    {
        return 'v0.12.*';
    }

    public function repository(): string
    {
        return "https://github.com/{$this->value}.git";
    }

    /**
     * The installer script at the root of the extension's repository for this operating system. Each one takes the
     * PHP binaries to install into as its arguments.
     *
     * @param  string  $os_family  A PHP_OS_FAMILY value.
     */
    public function installer(string $os_family): string
    {
        return $os_family === 'Darwin' ? 'install-macos.sh' : 'install-debian-trixie.sh';
    }

    /**
     * The package that carries the extension for a PHP series, in the php-io-extensions apt repository and Homebrew
     * tap alike.
     *
     * @param  string  $series  Such as 8.4, or 8.4-zts for the thread-safe PHP.
     */
    public function package(string $series): string
    {
        return 'php'.$series.'-'.str_replace('_', '-', $this->extension());
    }

    public function description(): string
    {
        return match ($this) {
            self::POSI => 'POSIX calls for GPIO character devices, I2C, SPI and serial ports',
            self::GPIOD => 'GPIO lines, their settings and edge events, through libgpiod 2.2',
            self::CHARDEV => 'the Linux character device requests that have no library: spidev, i2c-dev, fbdev, dma-heap and dma-buf',
            self::DRM => "libdrm's mode setting: connectors, modes, dumb buffers and framebuffers",
            self::FTDI => 'FTDI USB bridges such as the FT232H, through libftdi',
        };
    }

    /**
     * Why this operating system cannot have the extension, or null when it can. gpiod, chardev and drm bind Linux
     * interfaces; every manifest excludes Windows.
     *
     * @param  string  $os_family  A PHP_OS_FAMILY value.
     */
    public function unsupportedOn(string $os_family): ?string
    {
        return match (true) {
            $os_family === 'Windows' => 'not on Windows',
            $os_family !== 'Linux' && in_array($this, [self::GPIOD, self::CHARDEV, self::DRM], true) => 'Linux only',
            default => null,
        };
    }
}
