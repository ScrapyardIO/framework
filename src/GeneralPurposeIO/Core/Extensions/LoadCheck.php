<?php

namespace GeneralPurposeIO\Core\Extensions;

use GeneralPurposeIO\Core\Host;

/**
 * Whatever installed an extension, the PHP binary running the command is asked which version of it it loads.
 */
final class LoadCheck
{
    /**
     * @param  string  $by  What installed it, as the outcome names it: PIE, the installer, Homebrew, apt.
     * @return string The outcome: `installed`, or why the install did not take.
     */
    public static function outcome(Host $host, ScrapyardExtension $extension, string $by): string
    {
        $php = $host->phpBinary();
        [, $loaded] = $host->run([$php, '-r', "echo phpversion('{$extension->extension()}');"]);

        return match (true) {
            $loaded === '' => "installed by {$by}, but {$php} does not load it",
            ! ScrapyardExtension::accepts($loaded) => "installed by {$by}, but {$php} loads {$loaded}",
            default => 'installed',
        };
    }
}
