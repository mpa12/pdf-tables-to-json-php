# pdf-tables-to-json for PHP

**English** · [Русский](README.ru.md)

[![Line coverage](https://raw.githubusercontent.com/mpa12/pdf-tables-to-json-php/coverage-badge/coverage.svg)](docs/development/README.md#line-coverage)

Extract tables from scanned and searchable PDFs in PHP or Laravel. The client runs
[nine local utilities](https://github.com/mpa12/pdf-tables-to-json) and returns rows of strings.
It works best with visible cell borders. Borderless tables can go undetected.

[First extraction](docs/getting-started/quickstart.md) · [Scan to JSON example](docs/examples/README.md) · [PHP API](docs/reference/api.md) · [Laravel](docs/integration/laravel.md) · [All guides](docs/README.md)

## Installation

With PHP 8.3+ and Composer:

```sh
composer require mpa12/pdf-tables-to-json
```

[Install the native tools](docs/getting-started/installation.md) separately in the environment that runs PHP. The client starts local processes, so the binaries and PHP must share a filesystem. Create a private, writable workspace outside the web root as the account that processes PDFs:

```sh
mkdir -p -m 700 /var/tmp/pdf-tools
```

## Extract tables

With Composer's autoloader loaded, set the binary directory and input path for your application:

```php
use Mpa12\PdfTablesToJson\PdfTablesToJson;

$pdf = new PdfTablesToJson('/usr/bin', '/var/tmp/pdf-tools', timeout: 300);
$result = $pdf->extractTables('/data/input.pdf', workers: 2);
try {
    $tables = $result->data();
} finally {
    $result->cleanup();
}
```

`$tables` remains available after cleanup. If you need a temporary file, copy it first. [Explicit output files](docs/reference/results.md#keep-a-file) survive cleanup.

## Documentation

- [Methods and options](docs/reference/api.md) · [Results and files](docs/reference/results.md) · [Errors and timeouts](docs/reference/error-codes.md)
- [Run the examples](docs/examples/README.md) · [Export CSV](docs/guides/exporting-tables.md#save-csv) · [Inspect a debug report](docs/reference/debug-report.md)
- [Laravel](docs/integration/laravel.md) · [Docker](docs/integration/docker.md) · [Production and queues](docs/integration/production.md)
- [Compatibility](docs/reference/compatibility.md) · [FAQ](docs/faq.md) · [Development and tests](docs/development/README.md)
