# Development and contract tests

**English** · [Русский](../ru/development/README.md)

Run commands from this repository's root. The PHP tests use fake executables. You don't need a native checkout, OCR models or sample PDFs.

## Run checks locally

With PHP 8.3+ and Composer:

```sh
composer install
composer test
composer test -- --filter test_forwards_operation_and_options
composer lint
```

`composer lint` checks formatting. `composer format` applies fixes. Run `composer test:laravel` with Laravel installed. If another application provides the dependencies, point `PDF_TOOLS_AUTOLOAD` at its `vendor/autoload.php`. The tests still use this checkout's source.

`composer test -- --filter DocumentationExamplesTest` runs the four [PHP scripts](../examples/README.md) against the fixture. `vendor/bin/phpunit` runs both suites. Missing Laravel or unsupported process controls can produce skips.

## Run checks in Docker

The development image uses PHP 8.3 and Composer 2. Docker Compose mounts this checkout at `/app`. Rebuild after Dockerfile changes, not for each source edit. Run from the repository root:

```sh
# On Linux, match the checkout owner's UID and GID.
export LOCAL_UID=$(id -u) LOCAL_GID=$(id -g)
docker compose build --pull
docker compose run --rm php composer install
docker compose run --rm php composer test
docker compose run --rm php composer lint
docker compose run --rm php sh docker/test-laravel.sh
```

The Laravel helper installs Laravel 12 in a temporary directory. It leaves the checkout's Composer files and dependencies unchanged. The development image does not include the native PDF tools.

## Line coverage

The README badge shows the percentage of executable lines in `src/` covered by the contract and Laravel tests. It excludes the native PDF tools. GitHub Actions updates the SVG on the `coverage-badge` branch after a successful run on the default branch.

After the Docker setup above, run both suites with Xdebug in coverage mode:

```sh
docker compose run --rm php sh docker/test-laravel.sh --coverage
```

PHPUnit prints a summary and writes `coverage/cobertura.xml`.

## Trace a call

1. [PdfTablesToJson](../../src/PdfTablesToJson.php) validates options, resolves the fixed executable and checks the input and destination paths.
2. The client creates a random directory with mode `0700` and writes `request.json`. Symfony Process runs the binary with `--request-json` and the request path, without a shell.
3. The client checks the exit code, response fields and required artifacts. Each reported file must resolve inside this call's workspace or to the exact output path the caller supplied.
4. [OperationResult](../../src/OperationResult.php) exposes the response and delegates cleanup to [Workspace](../../src/Workspace.php). On failure, the client attempts cleanup and reports diagnostics through [OperationException](../../src/Exception/OperationException.php).

## Source and test map

Start with the [operation matrix and invariants](../reference/api.md#operation-matrix). The client launches a real subprocess in the contract suite, but the executable is a [PHP fixture](../../tests/fixtures/native.php). [FilesystemTestCase](../../tests/Support/FilesystemTestCase.php) sets up the test directories and removes them after each case.

| If you change… | Follow the dependency | Run these tests |
|---|---|---|
| Method signatures, defaults or option mapping | [PdfTablesToJson](../../src/PdfTablesToJson.php) → `execute()` → `request.json` | [Operations](../../tests/Integration/PdfTablesToJsonOperationsTest.php) |
| Envelope checks or required artifacts | `response()` → `validateOperation()` → [OperationResult](../../src/OperationResult.php) or [OperationException](../../src/Exception/OperationException.php) | [Protocol](../../tests/Integration/PdfTablesToJsonProtocolTest.php) |
| Executable, output or artifact containment | `execute()` and `output()` → [Workspace::contains()](../../src/Workspace.php) | [Paths](../../tests/Integration/PdfTablesToJsonPathsTest.php) and [Protocol](../../tests/Integration/PdfTablesToJsonProtocolTest.php) |
| Serialization or cleanup | `OperationResult::cleanup()` and the failure path in `execute()` → `Workspace::remove()` | [Result](../../tests/Integration/OperationResultTest.php) and [Workspace](../../tests/Integration/WorkspaceTest.php) |
| Process lifetime | `execute()` → Symfony Process → process group termination → cleanup | [Timeout](../../tests/Integration/PdfTablesToJsonTimeoutTest.php) |
| Laravel resolution or forwarding | [Configuration](../../config/pdf-tools.php) → [provider](../../src/Laravel/PdfToolsServiceProvider.php) → client singleton ← [facade](../../src/Laravel/PdfTablesToJson.php) | [Laravel integration](../../tests/Laravel/PdfToolsServiceProviderTest.php) |

## Change the contract

Add a regression test and update the fixture, [PHP signatures and options](../reference/api.md) and examples. New operations or options require coordinated changes to the native argument mapping, validation and [JSON protocol](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/json-protocol.md). Test both implementations.

Keep PHP examples and integration details here. Link to the [native documentation](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/README.md) for algorithms, OCR tuning and file formats. Use only synthetic PDFs for local examples.

## Maintain both languages

Update `README.md` and `README.ru.md` together. Mirror each `docs/<path>.md` page at `docs/ru/<path>.md`. Link to its translation below the title and translate internal links and heading anchors. Keep code examples identical and reuse the same scripts, images, PDFs and JSON files.

[Documentation](../README.md) · [Project overview](../../README.md)
