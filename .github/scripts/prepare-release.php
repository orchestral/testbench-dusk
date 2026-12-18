<?php

declare(strict_types=1);

/**
 * Prepare an orchestra/testbench-dusk release.
 *
 * Usage:
 *   php prepare-release.php <minor|patch> <dusk-dir> <notes-output>
 *
 * Requires a full clone of <dusk-dir> (tags included) and an authenticated `gh` CLI.
 *
 * Effects:
 * - Prepends a changelog entry to CHANGELOG-{major}.x.md, with:
 *   - "Update minimum support for Testbench / Testbench Core" lines when those minimums changed since the last release.
 *   - One item per merged PR since the last release that changes shipped code: PRs only touching files that are
 *     export-ignore'd in .gitattributes (CI, tests, docs...) or composer.json are left out.
 * - Writes the GitHub release notes (entry without version heading and date) to <notes-output>.
 * - Emits `version` and `previous` to $GITHUB_OUTPUT.
 */
const SECTION_ORDER = ['Added', 'Changes', 'Fixes', 'Deprecated', 'Removed'];

/** Requirement changes are summarised by the "Update minimum support" lines instead. */
const SUMMARISED_PATHS = ['composer.json'];

function fail(string $message): never
{
    fwrite(STDERR, "::error::{$message}\n");
    exit(1);
}

function output(string $key, string $value): void
{
    echo "{$key}={$value}\n";

    if (is_string($file = getenv('GITHUB_OUTPUT')) && $file !== '') {
        file_put_contents($file, "{$key}={$value}\n", FILE_APPEND);
    }
}

/** Run a command and return its output, failing on a non-zero exit code. */
function run(string $command): string
{
    exec($command.' 2>&1', $lines, $code);

    if ($code !== 0) {
        fail("Command failed ({$code}): {$command}\n".implode("\n", $lines));
    }

    return implode("\n", $lines);
}

/** Normalise the first version found in a constraint, e.g. "^9.52" => "9.52.0". */
function semver(?string $constraint): ?string
{
    if ($constraint === null || preg_match('/(\d+)\.(\d+)(?:\.(\d+))?/', $constraint, $m) !== 1) {
        return null;
    }

    return sprintf('%d.%d.%d', $m[1], $m[2], $m[3] ?? 0);
}

/** @return array<string, mixed> */
function composerAt(string $directory, string $ref): array
{
    return json_decode(run(sprintf('git -C %s show %s', escapeshellarg($directory), escapeshellarg("{$ref}:composer.json"))), true, flags: JSON_THROW_ON_ERROR);
}

/** Minimum orchestra/testbench-core version, falling back to what the required orchestra/testbench release requires. */
function coreMinimum(array $composer): ?string
{
    if (($core = semver($composer['require']['orchestra/testbench-core'] ?? null)) !== null) {
        return $core;
    }

    if (($testbench = semver($composer['require']['orchestra/testbench'] ?? null)) === null) {
        return null;
    }

    $json = run(sprintf("gh api -H 'Accept: application/vnd.github.raw' %s", escapeshellarg("repos/orchestral/testbench/contents/composer.json?ref=v{$testbench}")));

    return semver(json_decode($json, true, flags: JSON_THROW_ON_ERROR)['require']['orchestra/testbench-core'] ?? null);
}

function minimumLine(string $name, string $repository, ?string $from, ?string $to): ?string
{
    if ($from === null || $to === null || version_compare($to, $from, '<=')) {
        return null;
    }

    return "* Update minimum support for {$name} v{$to}+. ([v{$from}...v{$to}](https://github.com/orchestral/{$repository}/compare/v{$from}...v{$to}))";
}

/**
 * Paths left out of the distributed package (export-ignore in .gitattributes), e.g. "/tests" or "/CHANGELOG-*.md".
 *
 * @return list<string>
 */
function exportIgnored(string $directory): array
{
    $patterns = [];

    foreach (file("{$directory}/.gitattributes", FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        if (preg_match('/^(\S+)\s+.*\bexport-ignore\b/', trim($line), $m) === 1) {
            $patterns[] = ltrim($m[1], '/');
        }
    }

    return $patterns;
}

function isShipped(string $file, array $ignored): bool
{
    if (in_array($file, SUMMARISED_PATHS, true)) {
        return false;
    }

    foreach ($ignored as $pattern) {
        if (fnmatch($pattern, $file) || str_starts_with($file, rtrim($pattern, '/').'/')) {
            return false;
        }
    }

    return true;
}

function sectionFor(string $title): string
{
    return match (true) {
        preg_match('/^(Add|Adds|Added|Introduce|Introduces)\b/i', $title) === 1 => 'Added',
        preg_match('/^(Fix|Fixes|Fixed|Prevent|Prevents)\b/i', $title) === 1 => 'Fixes',
        preg_match('/^(Deprecate|Deprecates|Deprecated)\b/i', $title) === 1 => 'Deprecated',
        preg_match('/^(Remove|Removes|Removed|Drop|Drops)\b/i', $title) === 1 => 'Removed',
        default => 'Changes',
    };
}

if ($argc !== 4) {
    fail('Usage: php prepare-release.php <minor|patch> <dusk-dir> <notes-output>');
}

[, $bump, $directory, $notesFile] = $argv;

if (! in_array($bump, ['minor', 'patch'], true)) {
    fail("Invalid bump [{$bump}], expected minor or patch.");
}

// 1. Resolve the changelog and the last release (the major follows orchestra/testbench).
$composer = composerAt($directory, 'HEAD');
$testbench = semver($composer['require']['orchestra/testbench'] ?? null) ?? fail('composer.json does not require orchestra/testbench.');
$major = (int) $testbench;
$changelogPath = "{$directory}/CHANGELOG-{$major}.x.md";

if (($changelog = @file_get_contents($changelogPath)) === false) {
    fail("Unable to read {$changelogPath}.");
}

if (preg_match('/^## (\d+)\.(\d+)\.(\d+)[ \t]*$/m', $changelog, $c, PREG_OFFSET_CAPTURE) !== 1) {
    fail("Unable to find the latest version heading in {$changelogPath}.");
}

$previous = "{$c[1][0]}.{$c[2][0]}.{$c[3][0]}";
$previousTag = "v{$previous}";

if (trim(run(sprintf('git -C %s tag --list %s', escapeshellarg($directory), escapeshellarg($previousTag)))) === '') {
    fail("{$changelogPath} starts with {$previous}, but tag {$previousTag} does not exist.");
}

$version = $bump === 'minor'
    ? sprintf('%d.%d.0', $c[1][0], $c[2][0] + 1)
    : sprintf('%d.%d.%d', $c[1][0], $c[2][0], $c[3][0] + 1);

// 2. Minimum supported orchestra/testbench and orchestra/testbench-core.
$previousComposer = composerAt($directory, $previousTag);

$lines = array_filter([
    minimumLine('Testbench', 'testbench', semver($previousComposer['require']['orchestra/testbench'] ?? null), $testbench),
    minimumLine('Testbench Core', 'testbench-core', coreMinimum($previousComposer), coreMinimum($composer)),
]);

$sections = $lines === [] ? [] : ['Changes' => array_values($lines)];

// 3. Merged PRs since the last release, oldest first, that change shipped code.
$ignored = exportIgnored($directory);
$log = run(sprintf('git -C %s log --reverse --no-merges --format=%%s %s', escapeshellarg($directory), escapeshellarg("{$previousTag}..HEAD")));
$seen = [];

foreach (preg_split('/\R/', $log) ?: [] as $subject) {
    if (preg_match('/^(?:\[[\d.x]+\]\s+)?(.+?)\s+\(#(\d+)\)$/', trim($subject), $m) !== 1) {
        continue; // Not a squash-merged PR (direct pushes, merge-ups, "wip").
    }

    [, $title, $number] = $m;

    if (isset($seen[strtolower($title)])) {
        continue; // The same change backported to, or merged up from, another branch.
    }

    $files = array_filter(explode("\n", run(sprintf('gh api --paginate %s --jq %s', escapeshellarg("repos/orchestral/testbench-dusk/pulls/{$number}/files"), escapeshellarg('.[].filename')))));

    $shipped = array_filter($files, static fn (string $file): bool => isShipped($file, $ignored));

    if ($shipped === []) {
        echo "Skipping #{$number} ({$title}): no shipped files changed.\n";

        continue;
    }

    $seen[strtolower($title)] = true;
    $sections[sectionFor($title)][] = "* {$title}.";
}

if ($sections === []) {
    fail("Nothing to release on {$major}.x since {$previousTag}.");
}

// 4. Build the changelog entry / release notes, in the existing CHANGELOG order.
$blocks = [];

foreach ([...SECTION_ORDER, ...array_keys($sections)] as $name) {
    if (isset($sections[$name]) && ! isset($blocks[$name])) {
        $blocks[$name] = "### {$name}\n\n".implode("\n", $sections[$name]);
    }
}

$notes = implode("\n\n", $blocks)."\n";
$entry = "## {$version}\n\nReleased: ".gmdate('Y-m-d')."\n\n{$notes}\n";

file_put_contents($changelogPath, substr_replace($changelog, $entry, $c[0][1], 0));
file_put_contents($notesFile, $notes);

echo "\n{$entry}";

output('version', $version);
output('previous', $previous);
