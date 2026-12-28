<?php

namespace GeneralPurposeIO\Core\Setup;

use GeneralPurposeIO\Core\Extensions\ScrapyardExtension;

/**
 * The adapters scrapyard-io:install sets an application up for. Each value is the driver name the adapter's
 * package registers on the connection managers, and what --driver takes.
 */
enum Adapter: string
{
    case NATIVE = 'native';
    case FTDI = 'ftdi';

    /** The Composer package that registers the driver. */
    public function package(): string
    {
        return match ($this) {
            self::NATIVE => 'microscrap/scrapyard-linux',
            self::FTDI => 'microscrap/scrapyard-ftdi',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::NATIVE => "the board's own pins and buses on Linux: i2c-dev, spidev, serial ports, libgpiod and sysfs PWM",
            self::FTDI => 'an FTDI USB bridge such as the FT232H: MPSSE for I2C, SPI and pins, its UART for serial',
        };
    }

    /**
     * The config/gpio.php protocols the adapter has a driver for. The FTDI adapter has none for PWM.
     *
     * @return list<string>
     */
    public function protocols(): array
    {
        return match ($this) {
            self::NATIVE => ['uart', 'i2c', 'spi', 'digital-in', 'digital-out', 'pwm'],
            self::FTDI => ['uart', 'i2c', 'spi', 'digital-in', 'digital-out'],
        };
    }

    /**
     * The PHP extensions the adapter's package requires.
     *
     * @return list<ScrapyardExtension>
     */
    public function extensions(): array
    {
        return match ($this) {
            self::NATIVE => [ScrapyardExtension::POSI, ScrapyardExtension::GPIOD, ScrapyardExtension::CHARDEV, ScrapyardExtension::DRM],
            self::FTDI => [ScrapyardExtension::FTDI],
        };
    }

    /**
     * Why this operating system cannot have the adapter, or null when it can: the first reason one of its
     * extensions gives.
     *
     * @param  string  $os_family  A PHP_OS_FAMILY value.
     */
    public function unsupportedOn(string $os_family): ?string
    {
        foreach ($this->extensions() as $extension) {
            $reason = $extension->unsupportedOn($os_family);

            if (! is_null($reason)) {
                return $reason;
            }
        }

        return null;
    }

    /** Every driver name, for a message. */
    public static function names(): string
    {
        return implode(', ', array_map(fn (self $adapter): string => $adapter->value, self::cases()));
    }
}
