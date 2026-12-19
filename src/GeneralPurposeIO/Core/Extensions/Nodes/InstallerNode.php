<?php

namespace GeneralPurposeIO\Core\Extensions\Nodes;

use Throwable;
use GeneralPurposeIO\Core\Extensions\LoadCheck;
use GeneralPurposeIO\Core\Extensions\ScrapyardExtension;
use GeneralPurposeIO\Core\Host;
use Voyager\Workflows\Node;
use Voyager\Workflows\SharedBag;

/**
 * Clones each extension at its newest release on the ^0.12 line and runs the install script it ships for this
 * operating system, given the PHP binary running the command. The script builds for that binary, installs the module
 * into its extension directory and enables it; on Linux it asks for sudo itself, which is why it gets the terminal.
 */
class InstallerNode extends Node
{
    public function __construct(
        private Host $host = new Host,
    ) {
        parent::__construct();
    }

    public function prep(SharedBag $shared): mixed
    {
        return [
            'selected' => $shared->extensions_selected,
            'git' => $shared->git_binary,
            'output' => $shared->output ?? null,
        ];
    }

    /**
     * @return array<string, string> Extension name => outcome.
     */
    public function exec(mixed $prepRes): mixed
    {
        $results = [];
        foreach ($prepRes['selected'] as $package) {
            $extension = ScrapyardExtension::from($package);
            $directory = null;
            try {
                $tag = $this->newestTag($prepRes['git'], $extension);
                if (is_null($tag)) {
                    $results[$extension->extension()] = "failed (no {$extension->tagPattern()} release of {$extension->value})";

                    continue;
                }

                $directory = $this->host->temporaryDirectory();
                $clone = $directory.'/'.$extension->extension();
                [$exit] = $this->host->run([$prepRes['git'], 'clone', '--quiet', '--depth', '1', '--branch', $tag, $extension->repository(), $clone], $prepRes['output']);
                if ($exit !== 0) {
                    $results[$extension->extension()] = "failed (git clone exit code {$exit})";

                    continue;
                }

                $installer = $extension->installer($this->host->osFamily());
                if (! $this->host->exists($clone.'/'.$installer)) {
                    $results[$extension->extension()] = "failed ({$tag} has no {$installer})";

                    continue;
                }

                [$exit] = $this->host->run(['bash', $clone.'/'.$installer, $this->host->phpBinary()], $prepRes['output'], terminal: true);
                $results[$extension->extension()] = $exit === 0
                    ? LoadCheck::outcome($this->host, $extension, 'the installer')
                    : "failed (installer exit code {$exit})";
            } catch (Throwable $e) {
                $results[$extension->extension()] = "failed ({$e->getMessage()})";
            } finally {
                if (! is_null($directory)) {
                    $this->host->remove($directory);
                }
            }
        }

        return $results;
    }

    public function post(SharedBag $shared, mixed $prepRes, mixed $execRes): ?string
    {
        $shared->extension_results = $execRes;

        return null;
    }

    /** The highest release tag on the extension's version line, or null when there is none. */
    private function newestTag(string $git, ScrapyardExtension $extension): ?string
    {
        [$exit, $refs] = $this->host->run([$git, 'ls-remote', '--tags', '--refs', $extension->repository(), $extension->tagPattern()]);
        if ($exit !== 0) {
            return null;
        }

        $newest = null;
        foreach (preg_split('/\R/', $refs) as $line) {
            if (preg_match('#refs/tags/(v\d+\.\d+\.\d+)$#', trim($line), $match) !== 1
                || ! ScrapyardExtension::accepts(ltrim($match[1], 'v'))) {
                continue;
            }
            if (is_null($newest) || version_compare(ltrim($match[1], 'v'), ltrim($newest, 'v'), '>')) {
                $newest = $match[1];
            }
        }

        return $newest;
    }
}
