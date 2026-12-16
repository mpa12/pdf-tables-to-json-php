# Development and contract tests

Run commands from this repository's root. The PHP tests use fake executables. You don't need a native checkout, OCR models or sample PDFs.

## Trace a call

1. [PdfTablesToJson](../src/PdfTablesToJson.php) validates options, resolves the fixed executable and checks the input and destination paths.
2. The client creates a random directory with mode `0700` and writes `request.json`. Symfony Process runs the binary with `--request-json` and the request path, without a shell.
3. The client checks the exit code, response fields and required artifacts. Each reported file must resolve inside this call's workspace or to the exact output path the caller supplied.
4. [OperationResult](../src/OperationResult.php) exposes the response and delegates cleanup to [Workspace](../src/Workspace.php). On failure, the client attempts cleanup and reports diagnostics through [OperationException](../src/Exception/OperationException.php).

## Run checks locally

With PHP 8.3+ and Composer:

```sh
composer install
composer test
composer test -- --filter test_forwards_operation_and_options
composer lint
```

`composer lint` checks formatting. `composer format` applies fixes. Run `composer test:laravel` with Laravel installed. If another application provides the dependencies, point `PDF_TOOLS_AUTOLOAD` at its `vendor/autoload.php`. The tests still use this checkout's source.

## Run checks in Docker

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

## Change the contract

Add a regression case in [tests/Integration](../tests/Integration/) and update the [executable fixture](../tests/fixtures/native.php) if needed. For Laravel bindings, use [tests/Laravel](../tests/Laravel/). Check for skipped tests when Laravel or Linux process controls are unavailable.

New operations and options require changes in both repositories. Match the PHP methods and validation to the native argument checks, option allowlists, argument mapping and [response format](https://github.com/mpa12/pdf-tables-to-json/blob/main/docs/3_cli_json_protocol.md). Run the PHP and native tests. Fake executables cannot verify OCR quality or native file publication.

[Contents](0_start_here.md) · [Project overview](../README.md)
