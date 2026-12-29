# CLAUDE.md

This is the standalone PHP client for [pdf-tables-to-json](https://github.com/mpa12/pdf-tables-to-json). Run commands from this repository's root; no parent checkout is required.

## Build, test, and formatting

Requires PHP 8.3+ and Composer. Native binaries, system libraries and OCR models are installed separately; Composer does not install them.

```bash
composer install
composer test
composer test -- --filter test_forwards_operation_and_options
composer lint
composer format
composer test:laravel
```

For development without host PHP/Composer, use `docker compose build --pull`, then
`docker compose run --rm php composer install`. Prefix the Composer commands above
with `docker compose run --rm php`. On Linux export `LOCAL_UID=$(id -u)` and
`LOCAL_GID=$(id -g)` first to match checkout ownership. GitHub Actions uses this
same Dockerfile and Compose service. Run Laravel integration tests with
`docker compose run --rm php sh docker/test-laravel.sh`; this installs Laravel 12
in a temporary directory without changing the checkout's manifests or vendor.
The image does not include native PDF binaries or OCR models.

Tests use PHPUnit 12.5 and fake native executables; they do not prove native OCR behavior. Suites and bootstrap are configured in `phpunit.xml.dist`. The contract suite covers operation routing, validation, protocol responses, filesystem safety, cleanup and timeouts. Optional Laravel tests require Laravel dependencies; CI installs `laravel/framework:^12.0` before running them. `PDF_TOOLS_AUTOLOAD` can supply another application's dependencies while tests use this checkout's source code. Missing Laravel and unsupported process-control capabilities produce explicit skips.

Formatting uses Pint's Laravel preset in `pint.json`. Match the surrounding code's style.

## Architecture and contracts

This is a Symfony Process client, not FFI and not a Docker launcher. PHP and native binaries must share a filesystem. Laravel only configures and binds the same client.

- `src/PdfTablesToJson.php` exposes nine operations, validates options and runs fixed executable names without a shell.
- `src/Workspace.php` owns private workspaces and filesystem containment checks.
- `src/OperationResult.php` exposes successful responses and explicit cleanup.
- `src/Exception/OperationException.php` exposes failure diagnostics.
- `src/Laravel/` and `config/pdf-tools.php` provide optional Laravel integration.

Each call owns a private workspace with strict response/artifact containment checks. Successful calls return an `OperationResult`; callers explicitly invoke `cleanup()` to remove workspace artifacts. Caller-supplied output survives cleanup; failures clean the workspace. Do not rely on destructors for cleanup.

The native version-1 JSON adapter is the integration boundary. Stdout must contain a single response envelope; diagnostics are on stderr. `artifacts` is a JSON object, including when empty. `hasTables` is operation-dependent: detector/debug check whether any pages were retained, whereas fast/export use nonempty exported data. Debug always returns `report`, `pdf` and `json` artifacts. No-table detection can succeed without an output artifact. JSON `page` is the 1-based retained-page index, not the original PDF page number.

Adding options or operations requires coordinated changes in the separate native repository (positional/core validation, protocol allowlists, argument mapping, response/artifact mapping) and this package's public methods, validation and tests. Do not change only one side of the contract.

See `README.md` for setup, API, security and testing, and the native repository's [protocol documentation](https://github.com/mpa12/pdf-tables-to-json/blob/main/docs/3_cli_json_protocol.md) for the wire contract.
