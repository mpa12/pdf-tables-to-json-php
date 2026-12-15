# pdf-tables-to-json for PHP

A standalone Composer library for the nine native utilities from
[pdf-tables-to-json](https://github.com/mpa12/pdf-tables-to-json).
This package is maintained in its own
[repository](https://github.com/mpa12/pdf-tables-to-json-php).
Requires PHP ≥8.3 and
`symfony/process: ^7.4 || ^8.0`. When resolving dependencies from this directory,
`config.platform.php=8.3.0` selects the compatible Symfony 7.4 branch.
In an application, Composer uses **the application's** `config.platform`, not
the dependency's setting; Symfony 8 requires PHP ≥8.4. The package has not been published.

## Installation

Add a path repository pointing to this directory and the dependency
`"mpa12/pdf-tables-to-json": "@dev"` to your application's `composer.json`, then run
`composer update mpa12/pdf-tables-to-json`. For production, pin dependency versions
using the application's lock file.

```json
{
  "repositories": [{"type": "path", "url": "../pdf-tables-to-json-php"}],
  "require": {"mpa12/pdf-tables-to-json": "@dev"}
}
```

Composer does not install native binaries, system libraries, or OCR models.
Install them separately using the native project's
[build and installation guide](https://github.com/mpa12/pdf-tables-to-json/blob/main/docs/1_build_and_usage.md)
or [Debian package guide](https://github.com/mpa12/pdf-tables-to-json/blob/main/docs/11_packaging.md).
The Debian package targets Ubuntu 24.04 amd64 and installs binaries in `/usr/bin`;
use that as the binary directory instead of `/opt/pdf-tools/bin` in the example below.

PHP and the native utilities must share a filesystem. This client launches local
subprocesses; it is not FFI or a Docker launcher. The binary and workspace
directories must already exist; the workspace directory must be writable by PHP.
Do not use a publicly accessible web directory. For example, create the workspace
as the account that will run processing:

```sh
mkdir -p /var/tmp/pdf-tools
```

```php
use Mpa12\PdfTablesToJson\PdfTablesToJson;
use Mpa12\PdfTablesToJson\Exception\OperationException;

$pdf = new PdfTablesToJson('/opt/pdf-tools/bin', '/var/tmp/pdf-tools', timeout: 300);
try {
    $result = $pdf->processPdf('/data/input.pdf', workers: 2);
    try {
        $tables = $result->data();
        echo $result->toJson(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    } finally {
        $result->cleanup();
    }
} catch (OperationException $e) {
    // operation, errorCode, stdout, stderr, and exitCode are available for diagnostics.
    error_log($e->getMessage()."\n".$e->stderr);
}
```

## API

All methods return `Mpa12\PdfTablesToJson\OperationResult`.

| Method | Parameters after `string $input` |
|---|---|
| `processPdf` | `int $workers = 2` (1–32) |
| `processPdfDebug` | — |
| `contrastPdf` | `?string $output = null, int $threshold = 180` (0–255) |
| `denoisePdf` | `?string $output = null, int $maxArea = 4, int $threshold = 245` (1–1000; 1–255) |
| `rotatePdf` | `?string $output = null` |
| `redLinesPdf` | `?string $output = null` |
| `detectTablesPdf` | `?string $output = null` |
| `textLayerPdf` | `?string $output = null, string $languages = 'rus+eng'` |
| `tablesToJson` | `?string $output = null` |

`data()` returns tables, or an empty array when no data is available.
`artifacts()` maps names to absolute paths; `outputPath()` returns the
`artifacts.output` path or `null`. `hasTables()` returns `bool|null`:
`null` means the operation did not report this field. `toArray()` and
`toJson()` represent the complete successful protocol response; `toJson()`
preserves an empty `artifacts` value as an object `{}`. `workspaceDirectory()`
returns the result's workspace directory.

For `detectTablesPdf`, finding no tables is a successful result:
`hasTables() === false`, with no artifacts. In this case, `processPdfDebug`
returns empty data and only `contrast`, `denoise`, and `rotated` artifacts;
when tables are found, it also returns `detected`, `textLayer`, and `json`.

```php
$result = $pdf->rotatePdf('/data/input.pdf', '/data/rotated.pdf');
echo $result->outputPath();
$result->cleanup(); // /data/rotated.pdf is preserved
```

## Lifetime and security

Each call creates a separate random workspace directory with permissions 0700.
The result **does not delete files in its destructor**. Call `cleanup()` after
copying or reading the artifacts you need; repeated calls are safe.
On failure, the workspace is removed automatically. A caller-supplied `output`
is never deleted by the library; its parent directory must exist, and the path
must be outside the workspace root. The native utility refuses to overwrite an
existing file (`output_exists`). Publication is atomic and never replaces an
existing path; the filesystem must support hard links. Input and output must differ.

Only `Symfony Process` with an argument array is used, without a shell.
Only the nine fixed binary names within the configured directory are allowed.
Input, output, and request paths are converted to absolute paths. The stdout
response must be a single protocol version 1 JSON document: status, exit code,
field types, required artifacts, and path boundaries are validated.
In JSON, `artifacts` must be an object, not an array; an empty object is
represented as a regular PHP array `[]` when returned by `artifacts()`.
Stderr diagnostics are kept separate from JSON.

On Linux, when `/bin/setsid` and `posix_kill` are available, the process runs
in a separate group; on timeout, the group receives SIGKILL before the workspace
is removed. This covers ordinary workers that inherit the group, but not
processes that leave the group/session themselves. Without these facilities,
Symfony stops the main process; termination of all descendants is not guaranteed.
For strict isolation, run processing in a container/cgroup. Trust the installed
binaries and protect the workspace root against unauthorized writes; the library
is not an executable sandbox.

## Laravel

The core does not depend on Laravel. The package includes an auto-discovered
`PdfToolsServiceProvider` and a Facade. Settings are in `config/pdf-tools.php`;
environment variables are `PDF_TOOLS_BINARY_DIRECTORY`,
`PDF_TOOLS_WORKSPACE_DIRECTORY`, and `PDF_TOOLS_TIMEOUT`.

```php
use Mpa12\PdfTablesToJson\Laravel\PdfTablesToJson;

$result = PdfTablesToJson::processPdf('/data/report.pdf', workers: 2);
try {
    $tables = $result->data();
} finally {
    $result->cleanup();
}
```

Constructor injection is also available: `\Mpa12\PdfTablesToJson\PdfTablesToJson $pdf`.
Create `storage/app/pdf-tools` during deployment, or the configured workspace
directory. The configuration publishing tag is `pdf-tools-config`. Use a queue
for long-running operations; its timeout should exceed the processing timeout.
To test integration with an installed Laravel version, run `composer test:laravel`
(or `vendor/bin/phpunit --testsuite laravel`). This optional smoke test checks explicit configuration,
singleton resolution, Facade argument forwarding and result cleanup; it does not
assert environment-derived defaults or config publishing. It reports a skip when
Laravel is unavailable. Use `PDF_TOOLS_AUTOLOAD` explicitly if Laravel lives in
another application's Composer dependencies.

## Code style

Install development dependencies and run Laravel Pint from this directory:

```sh
composer install
composer lint     # Check only; exits nonzero on style violations.
composer format   # Apply fixes.
```

`pint.json` selects the Laravel preset. Checks include `src`, `config`, and
`tests`; Composer dependencies in `vendor` are excluded by Pint.

## Testing without PDF dependencies

```sh
composer install
composer test
composer test -- --filter test_forwards_operation_and_options
composer test:laravel
# Use an existing application's Composer dependencies:
PDF_TOOLS_AUTOLOAD=/path/to/backend/vendor/autoload.php vendor/bin/phpunit --testsuite contract
```

Tests use PHPUnit 12.5 (PHP 8.3+) and `phpunit.xml.dist`. The shared bootstrap
uses this package's autoloader by default. `PDF_TOOLS_AUTOLOAD` supplies external
dependencies while tests use this checkout's source code. PHPUnit must be installed;
actual PDF tools and OCR models are not needed.

The `contract` suite in `tests/Integration/` covers operation routing, options,
protocol responses, serialization, result lifetime, filesystem safety and timeouts.
Parameterized cases use named data providers. Shared filesystem fixtures live in
`tests/Support/`, executable doubles in `tests/fixtures/`, and optional Laravel
tests in `tests/Laravel/`. Run `vendor/bin/phpunit` for both suites.

Each test owns a temporary directory cleaned in `tearDown()`, including failed
and skipped tests. The executable fixture does not test native PDF processing or
native atomic publication. On Linux with `/proc`, `posix_kill`, and `/bin/setsid`,
the timeout test checks a descendant's readiness and termination, including zombies
awaiting reaping. Unsupported capabilities and missing Laravel produce explicit skips.

CI runs contract tests and formatting checks on PHP 8.3, then installs Laravel 12
for the optional integration suite. CI-only Composer dependency changes are not
committed to the repository.

## Contributing

Run development commands above from this repository's root; a native checkout is
not required for the contract tests. Keep changes focused, add a regression test
for bug fixes, and keep formatting-only changes separate from behavior changes.
Before submitting, run `composer test` and `composer lint`. Laravel changes also
need `composer test:laravel` with Laravel dependencies installed. Include checks
run, failures or skips, and documentation updates in the pull request.

Adding operations or options requires coordinated changes in both repositories:
update this package's public methods, validation, and contract tests alongside
native positional/core validation, protocol option allowlists and argument mapping,
and response/artifact handling. Changes at this boundary need both the PHP contract
suite and native tests; fake executables do not validate native OCR behavior.
See the native [architecture](https://github.com/mpa12/pdf-tables-to-json/blob/main/docs/2_architecture.md),
[CLI protocol](https://github.com/mpa12/pdf-tables-to-json/blob/main/docs/3_cli_json_protocol.md),
and [contributor guide](https://github.com/mpa12/pdf-tables-to-json/blob/main/docs/10_contributing.md).
The [JSON output format](https://github.com/mpa12/pdf-tables-to-json/blob/main/docs/9_table_export.md)
is also maintained by the native project; `page` is the 1-based retained-page
index, not the original PDF page number.
