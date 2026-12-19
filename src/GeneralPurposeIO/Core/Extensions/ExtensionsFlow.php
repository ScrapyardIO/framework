<?php

namespace GeneralPurposeIO\Core\Extensions;

use GeneralPurposeIO\Core\Extensions\Nodes\ExtensionInstallNode;
use GeneralPurposeIO\Core\Extensions\Nodes\ExtensionSelectNode;
use GeneralPurposeIO\Core\Extensions\Nodes\ExtensionStateNode;
use GeneralPurposeIO\Core\Extensions\Nodes\InstallerNode;
use GeneralPurposeIO\Core\Extensions\Nodes\PackageInstallNode;
use GeneralPurposeIO\Core\Extensions\Nodes\PhpConfigFinderNode;
use GeneralPurposeIO\Core\Extensions\Nodes\PieFinderNode;
use GeneralPurposeIO\Core\Extensions\Nodes\PieInstallNode;
use GeneralPurposeIO\Core\Extensions\Nodes\RouteSelectNode;
use GeneralPurposeIO\Core\Host;
use Voyager\Workflows\Flow;

/**
 * Installs the ScrapyardIO PHP extensions this operating system can have, for the PHP binary running the command, by
 * the route picked: a clone of each extension run through its own installer, PIE, or the ready-built packages of apt
 * or Homebrew.
 *
 *     state → select extensions → choose route ─┬─ run-installers   → InstallerNode
 *                                                ├─ install-packages → PackageInstallNode
 *                                                └─ find-php-config  → find-pie → (install-pie) → install-with-pie
 *
 * Reads from the bag: `interactive` (bool), `only` (an extension name, or unset for the list), `via` (a route, or unset
 * to ask), `output` (a callable given what the installers print when they do not have the terminal). Writes
 * `extension_results` (name => outcome), or `extensions_note` when it ends without installing.
 *
 * Every transition has a name. A node stops the flow by returning null, which a Flow reads as "default", and no node
 * here has a default successor.
 */
class ExtensionsFlow extends Flow
{
    public function __construct(Host $host = new Host)
    {
        $state = new ExtensionStateNode($host);
        $php_config = new PhpConfigFinderNode($host);
        $pie_finder = new PieFinderNode($host);
        $pie_install = new PieInstallNode($host);
        $select = new ExtensionSelectNode;
        $install = new ExtensionInstallNode($host);

        $route = new RouteSelectNode($host);
        $installer = new InstallerNode($host);
        $packages = new PackageInstallNode($host);

        $state->next($select, 'select-extensions');
        $select->next($route, 'choose-route');
        $route->next($installer, 'run-installers');
        $route->next($packages, 'install-packages');
        $route->next($php_config, 'find-php-config');
        $php_config->next($pie_finder, 'find-pie');
        $pie_finder->next($install, 'install-with-pie');
        $pie_finder->next($pie_install, 'install-pie');
        $pie_install->next($install, 'install-with-pie');

        parent::__construct($state);
    }
}
