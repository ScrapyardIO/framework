<?php

namespace GeneralPurposeIO\Core\Setup;

/**
 * Sets an adapter's driver as the default of each protocol it serves in an application's config/gpio.php, as
 * the file is published: 'protocol' => ['default' => 'name'].
 */
final class GpioDefaults
{
    /**
     * @param  string  $code  The contents of config/gpio.php.
     * @return array{code: string, set: list<string>, missing: list<string>} The new contents, the protocols now
     *         on the adapter's driver, and those the file has no default for.
     */
    public static function apply(string $code, Adapter $adapter): array
    {
        $set = [];
        $missing = [];

        foreach ($adapter->protocols() as $protocol) {
            $pattern = "/('".preg_quote($protocol, '/')."'\s*=>\s*\[\s*'default'\s*=>\s*)'[^']*'/";

            if (preg_match($pattern, $code) !== 1) {
                $missing[] = $protocol;

                continue;
            }

            $code = (string) preg_replace($pattern, "\$1'{$adapter->value}'", $code, 1);
            $set[] = $protocol;
        }

        return ['code' => $code, 'set' => $set, 'missing' => $missing];
    }
}
