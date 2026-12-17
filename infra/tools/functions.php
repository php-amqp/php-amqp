<?php

namespace AMQP;

use DateTimeImmutable;
use DOMDocument;
use InvalidArgumentException;
use RuntimeException;
use SimpleXMLElement;
use function dom_import_simplexml;
use function escapeshellarg;
use function escapeshellcmd;
use function exec;
use function file_get_contents;
use function file_put_contents;
use function preg_match;
use function simplexml_import_dom;
use function strpos;
use function sys_get_temp_dir;
use function tempnam;
use function trim;

const BASE_DIR = __DIR__ . '/../../';
const STABILITY_REGEX = '(?:alpha|beta|dev|RC)\d*';
const MAJOR_MINOR_PATCH = '\d+\.\d+\.\d+';
const VERSION_REGEX = MAJOR_MINOR_PATCH . '(?:' . STABILITY_REGEX . ')?';
const VERSION_REGEX_DEV = MAJOR_MINOR_PATCH . 'dev';
const HEADER_VERSION_FILE = BASE_DIR . '/php_amqp_version.h';
const HEADER_VERSION_TEMPLATE = <<<'EOS'
#define PHP_AMQP_VERSION_MAJOR {major}
#define PHP_AMQP_VERSION_MINOR {minor}
#define PHP_AMQP_VERSION_PATCH {patch}
#define PHP_AMQP_VERSION_EXTRA "{extra}"
#define PHP_AMQP_VERSION "{major}.{minor}.{patch}{extra}"
#define PHP_AMQP_VERSION_ID {id}

EOS;
const PACKAGE_XML = BASE_DIR . '/package.xml';
const ISSUE_URL_TEMPLATE = 'https://github.com/php-amqp/php-amqp/issues/%d';
const COMMIT_URL_TEMPLATE = 'https://github.com/php-amqp/php-amqp/commit/%s';
const CHANGELOG_MD = BASE_DIR . '/CHANGELOG.md';
const COMPARE_URL_TEMPLATE = 'https://github.com/php-amqp/php-amqp/compare/%s...%s';
// Release commits from before the switch to conventional commits
const COMMIT_MESSAGE_CHANGELOG_IGNORED = ['[RM]', 'Back to dev'];
const CONVENTIONAL_COMMIT_REGEX = '(?P<type>build|chore|ci|docs|feat|fix|perf|refactor|revert|style|test)'
    . '(?:\\((?P<scope>[\\w.\\/-]+)\\))?(?P<breaking>!)?: (?P<description>\\S.*)';
// Commit types missing here (build, chore, ci, refactor, style, test) do not affect users and are left out
const CHANGELOG_SECTIONS = [
    'breaking' => 'Breaking changes',
    'feat' => 'Features',
    'fix' => 'Bug fixes',
    'perf' => 'Performance',
    'revert' => 'Reverts',
    'docs' => 'Documentation',
    // Commits from before the switch to conventional commits
    'other' => 'Other changes',
];
const SOURCE_VERSION_REGEX = '(#define\s+PHP_AMQP_VERSION\s+)"(?P<version>' . VERSION_REGEX . ')"';

function re(string ...$regex): string
{
    return '@^' . str_replace('@', '\\@', implode('', $regex)) . '$@mD';
}

function gitFetch(): void
{
    executeCommand('git fetch --all');
}

function packageXml(): DOMDocument
{
    static $doc;

    if (!$doc) {
        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->formatOutput = true;
        $doc->preserveWhiteSpace = false;
        $doc->load(PACKAGE_XML);
    }

    return $doc;
}

function savePackageXml(): void
{
    packageXml()->save(PACKAGE_XML);
    $packageXml = PACKAGE_XML;
    $pretty = executeCommand(sprintf('XMLLINT_INDENT="    " xmllint --format %s', $packageXml));
    file_put_contents(PACKAGE_XML, $pretty);
}

function getPackageVersion(): string
{
    $xml = simplexml_import_dom(packageXml());
    assert($xml !== null);

    $release = $xml->version->release;

    validateVersion((string) $release);

    return $release;
}

function setPackageVersion(string $nextVersion): void
{
    $xml = simplexml_import_dom(packageXml());
    assert($xml !== null);

    $xml->version->release = $nextVersion;
    $xml->version->api = $nextVersion;
}

function setChangelog(string $changelog): void
{
    $xml = simplexml_import_dom(packageXml());
    assert($xml !== null);

    $noteNode = dom_import_simplexml($xml->notes);
    assert($noteNode !== null);
    foreach ($noteNode->childNodes as $child) {
        $noteNode->removeChild($child);
    }
    $noteNode->appendChild(packageXml()->createCDATASection($changelog));
}

function modifyInteractive(string $text): string
{
    $file = tempnam(sys_get_temp_dir(), __FUNCTION__);
    file_put_contents($file, $text);

    $editor = $_SERVER['EDITOR'] ?? 'vim';
    $command = sprintf('%s %s > `tty`', escapeshellcmd($editor), escapeshellarg($file));

    system($command);

    $updatedText = trim(file_get_contents($file));

    if ($updatedText === '') {
        modifyInteractive($text);
    }

    return $updatedText;
}

function setDate(DateTimeImmutable $now): void
{
    $xml = simplexml_import_dom(packageXml());
    assert($xml !== null);

    $xml->date = $now->format('Y-m-d');
    $xml->time = $now->format('H:i:s');
}

function addFilesToPackageXml(SimpleXMLElement $dir, string $expression, string $role): void
{
    $files = executeCommand('git ls-files -z -- ' . escapeshellarg(':(top,glob)' . $expression));
    foreach (explode("\0", $files) as $file) {
        if ($file === '' || $file === 'config.h') {
            continue;
        }

        $child = $dir->addChild('file');
        $child->addAttribute('name', $file);
        $child->addAttribute('role', $role);
    }
}

function removeFromPackageXmlNodes(SimpleXMLElement $el, string $expression): void
{
    $nodesToDelete = [];

    foreach ($el->children() as $file) {
        if (fnmatch($expression, (string) $file['name'])) {
            $nodesToDelete[] = $file;
        }
    }

    foreach ($nodesToDelete as $node) {
        $dom = dom_import_simplexml($node);
        assert($dom !== null);
        $dom->parentNode->removeChild($dom);
    }
}

function updateFiles(): void
{
    $xml = simplexml_import_dom(packageXml());
    assert($xml !== null);
    $sourceExpressions = ['*.[ch]', 'generated/*_arginfo.h'];
    $testPatterns = ['*.phpt', '*.php.inc'];
    $stubExpressions = [
        'stubs/*.php',
        'stubs/AMQP/*.php',
        'stubs/AMQP/Exceptions/*.php',
        'stubs/AMQP/Flags/*.php',
        'stubs/AMQP/Values/*.php',
    ];

    foreach ($sourceExpressions as $sourceExpression) {
        removeFromPackageXmlNodes($xml->contents->dir, $sourceExpression);
    }
    // fnmatch() matches slashes by default. Git's glob pathspec needs ** for nested suites.
    foreach ($testPatterns as $pattern) {
        removeFromPackageXmlNodes($xml->contents->dir, 'tests/' . $pattern);
    }
    foreach ($stubExpressions as $stubExpression) {
        removeFromPackageXmlNodes($xml->contents->dir, $stubExpression);
    }
    foreach ($sourceExpressions as $sourceExpression) {
        addFilesToPackageXml($xml->contents->dir, $sourceExpression, 'src');
    }
    foreach ($testPatterns as $pattern) {
        addFilesToPackageXml($xml->contents->dir, 'tests/**/' . $pattern, 'test');
    }
    foreach ($stubExpressions as $stubExpression) {
        addFilesToPackageXml($xml->contents->dir, $stubExpression, 'doc');
    }
}

function getSourceVersion(): string
{
    $content = file_get_contents(HEADER_VERSION_FILE);

    if (!preg_match(re(SOURCE_VERSION_REGEX), $content, $matches)) {
        throw new RuntimeException('Cannot read the version from ' . HEADER_VERSION_FILE);
    }

    return $matches['version'];
}

function validateVersion(string $version, string $pattern = VERSION_REGEX): void
{
    if (!preg_match('/\A' . $pattern . '\z/', $version)) {
        throw new InvalidArgumentException('Invalid version ' . $version);
    }
}

function setSourceVersion(string $nextVersion): void
{
    validateVersion($nextVersion);
    [$major, $minor, $patchExtra] = explode('.', $nextVersion);
    preg_match('/^(?P<patch>\d+)(?P<extra>\w*)$/', $patchExtra, $matches);
    $patch = $matches['patch'];
    $extra = $matches['extra'];

    if ($major > 0) {
        $id = sprintf('%d%02d%02d', $major, $minor, $patch);
    } else {
        $id = sprintf('%02d%02d', $minor, $patch);
    }
    if (strlen($id) !== 5) {
        throw new InvalidArgumentException('Version does not fit PHP_AMQP_VERSION_ID');
    }

    file_put_contents(
        HEADER_VERSION_FILE,
        strtr(
            HEADER_VERSION_TEMPLATE,
            [
                '{major}' => $major,
                '{minor}' => $minor,
                '{patch}' => $patch,
                '{extra}' => $extra,
                '{id}' => $id,
            ]
        )
    );
}

// The branch a release is cut from, e.g. develop-2.x for 2.x releases and develop-3.x for 3.x releases
function getCurrentBranch(): string
{
    return executeCommand('git symbolic-ref --short HEAD');
}

// Releases are cut from the develop branch of their major version, from a checkout identical to the fetched branch so
// the changelog describes the packaged code
function assertReleaseBranch(string $version): void
{
    $branch = getCurrentBranch();

    if (!preg_match('/^develop-(?P<major>\d+)\.x$/', $branch, $matches)) {
        printf("Releases are cut from a develop-<major>.x branch, not from %s\n", $branch);
        exit(1);
    }

    if ((int) explode('.', $version)[0] !== (int) $matches['major']) {
        printf("Version %s does not belong on %s, check out develop-%d.x\n", $version, $branch, (int) $version);
        exit(1);
    }

    $remote = 'origin/' . $branch;
    if (executeCommand('git rev-parse HEAD') !== executeCommand(sprintf('git rev-parse %s', escapeshellarg($remote)))) {
        printf("%s is not at %s, pull or push before releasing\n", $branch, $remote);
        exit(1);
    }

    $changes = executeCommand('git status --porcelain --untracked-files=all');
    if ($changes !== '') {
        printf("Release requires a clean working tree. Commit or stash these changes first:\n%s\n", $changes);
        exit(1);
    }
}

// Only tags of the current branch: 2.x releases must not follow on from a 3.x tag
function getPreviousVersion(): string
{
    $versions = array_map(
        static fn (string $v) => ltrim($v, 'v'),
        explode("\n", executeCommand('git tag --list --merged HEAD'))
    );
    usort($versions, static fn (string $l, string $r) => version_compare($l, $r));

    return end($versions);
}

function versionToTag(string $version): string
{
    return sprintf('v%s', $version);
}

function isIgnoredMessage(string $message): bool
{
    foreach (COMMIT_MESSAGE_CHANGELOG_IGNORED as $pattern) {
        if (strpos($message, $pattern) !== false) {
            return true;
        }
    }

    return false;
}

/**
 * @return array{type: string, scope: ?string, breaking: bool, description: string}|null
 */
function parseConventionalCommit(string $subject, string $body = ''): ?array
{
    if (!preg_match(re(CONVENTIONAL_COMMIT_REGEX), $subject, $matches)) {
        return null;
    }

    return [
        'type' => $matches['type'],
        'scope' => $matches['scope'] !== '' ? $matches['scope'] : null,
        'breaking' => $matches['breaking'] === '!' || preg_match('/^BREAKING[ -]CHANGE: /m', $body) === 1,
        'description' => $matches['description'],
    ];
}

/**
 * @return list<array{hash: string, subject: string, body: string}>
 */
function getCommits(string $range): array
{
    $log = executeCommand(sprintf('git log --no-merges --format=%%h%%x1f%%s%%x1f%%b%%x1e %s', escapeshellarg($range)));

    $commits = [];
    foreach (array_filter(array_map('trim', explode("\x1e", $log))) as $record) {
        [$hash, $subject, $body] = explode("\x1f", $record);
        $commits[] = [
            'hash' => $hash,
            'subject' => trim($subject),
            'body' => trim($body),
        ];
    }

    return $commits;
}

function buildChangelog(string $nextTag, string $previousTag, string $until = 'HEAD'): string
{
    $sections = array_fill_keys(array_keys(CHANGELOG_SECTIONS), []);

    foreach (getCommits(sprintf('%s..%s', $previousTag, $until)) as $commit) {
        $message = $commit['subject'];

        if (isIgnoredMessage($message)) {
            continue;
        }

        $issueId = null;
        if (preg_match('/^(?P<message>.*)\s+\(#(?P<issueId>\d+)\)$/', $message, $matches)) {
            $message = $matches['message'];
            $issueId = $matches['issueId'];
        }

        $conventional = parseConventionalCommit($message, $commit['body']);
        if ($conventional === null) {
            $section = 'other';
        } elseif ($conventional['breaking']) {
            $section = 'breaking';
        } else {
            $section = $conventional['type'];
        }

        if (!isset($sections[$section])) {
            continue;
        }

        $link = $issueId
            ? sprintf('[#%d](%s)', $issueId, sprintf(ISSUE_URL_TEMPLATE, $issueId))
            : sprintf('[%s](%s)', $commit['hash'], sprintf(COMMIT_URL_TEMPLATE, $commit['hash']));
        $scope = $conventional['scope'] ?? null;
        $description = ucfirst($conventional['description'] ?? $message);
        $sections[$section][] = $scope !== null
            ? sprintf('- **%s:** %s (%s)', $scope, $description, $link)
            : sprintf('- %s (%s)', $description, $link);
    }

    $changelog = '';
    foreach (array_filter($sections) as $section => $lines) {
        sort($lines);
        $changelog .= sprintf("### %s\n\n%s\n\n", CHANGELOG_SECTIONS[$section], implode("\n", $lines));
    }

    if ($changelog === '') {
        $changelog = "No user-facing changes.\n\n";
    }

    return $changelog . sprintf("Full list of changes: %s\n", sprintf(COMPARE_URL_TEMPLATE, $previousTag, $nextTag));
}

function addReleaseToChangelogFile(string $version, DateTimeImmutable $date, string $changelog): void
{
    $content = file_get_contents(CHANGELOG_MD);
    $release = sprintf("## %s (%s)\n\n%s\n\n", $version, $date->format('Y-m-d'), trim($changelog));

    // Newest release first, right below the introduction
    $position = strpos($content, "\n## ");
    $content = $position === false
        ? rtrim($content) . "\n\n" . $release
        : substr($content, 0, $position + 1) . $release . substr($content, $position + 1);

    file_put_contents(CHANGELOG_MD, rtrim($content) . "\n");
}

function archiveRelease(): void
{
    $dom = packageXml();
    $xml = simplexml_import_dom($dom);
    assert($xml !== null);

    $release = $dom->createElementNS('http://pear.php.net/dtd/package-2.0', 'release');

    $elements = ['date', 'time', 'version', 'stability', 'license', 'notes'];
    foreach ($elements as $element) {
        $elementXml = dom_import_simplexml($xml->{$element});
        assert($elementXml !== null);
        $release->appendChild($elementXml->cloneNode(true));
    }

    $changelogDom = dom_import_simplexml($xml->changelog);
    assert($changelogDom !== null);
    $changelogDom->insertBefore($release, $changelogDom->firstChild);
}

function setStability(string $nextVersion): void
{
    $dom = packageXml();
    $xml = simplexml_import_dom($dom);
    assert($xml !== null);

    $stability = preg_match(re('.*(?<stability>' . STABILITY_REGEX . ')'), $nextVersion, $matches)
        ? $matches['stability']
        : 'stable';
    $stability = $stability === 'dev' ? 'devel' : $stability;
    $stability = strpos($stability, 'RC') === 0 ? 'beta' : $stability;
    $stability = strpos($stability, 'alpha') === 0 ? 'alpha' : $stability;
    $stability = strpos($stability, 'beta') === 0 ? 'beta' : $stability;

    $xml->stability->release = $stability;
    $xml->stability->api = $stability;
}

function executeCommand(string $command): string
{
    exec($command, $output, $returnCode);

    if ($returnCode !== 0) {
        printf("Could not execute command \"%s\"\n", $command);
        echo implode(PHP_EOL, $output);
        echo "\n";
        exit(1);
    }

    return implode("\n", $output);
}

function validatePackage(): void
{
    executeCommand('pecl package-validate');
}

function peclPackage(string $nextVersion): string
{
    executeCommand('pecl package');

    $archive = 'amqp-' . $nextVersion . '.tgz';
    if (!file_exists(BASE_DIR . $archive)) {
        echo "Could not find {$archive}\n";
        exit(1);
    }

    return $archive;
}

function gitCommit(string $nextVersion, string $message): void
{
    executeCommand(
        sprintf(
            'git commit -m "chore(release): %s %s" %s %s %s',
            $message,
            $nextVersion,
            HEADER_VERSION_FILE,
            PACKAGE_XML,
            CHANGELOG_MD
        )
    );
}

function gitTag(string $nextVersion): string
{
    $nextTag = versionToTag($nextVersion);

    executeCommand(sprintf("git tag %s -m '[RM] release %s'", $nextTag, $nextVersion));

    return $nextTag;
}
