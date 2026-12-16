# Installation and first extraction

## Install both parts

In your PHP 8.3+ application, run:

```sh
composer require mpa12/pdf-tables-to-json
```

Composer installs the client and Symfony Process. Install the native executables, shared libraries and OCR models separately. Follow the [native build guide](https://github.com/mpa12/pdf-tables-to-json/blob/main/docs/1_build_and_usage.md) or the [Debian package guide](https://github.com/mpa12/pdf-tables-to-json/blob/main/docs/11_packaging.md) for Ubuntu 24.04 amd64.

PHP starts the executables directly. If a queue worker runs in a container, install the tools there and mount the input files there too. The client runs local processes, not Docker commands.

## Prepare a private directory

Run this as the account that processes PDFs. Keep the directory outside the web root and deny other users write access.

```sh
mkdir -p -m 700 /var/tmp/pdf-tools
```

Both directories must exist before you create the client. The example uses `/usr/bin`, the Debian package location. For a local build, use the absolute path to `build/bin` instead. The timeout applies to each process and must be a positive, finite number of seconds. It defaults to 300.

## Print the tables

Save this as `extract.php` next to `vendor/`:

```php
<?php

use Mpa12\PdfTablesToJson\PdfTablesToJson;

require __DIR__.'/vendor/autoload.php';

$pdf = new PdfTablesToJson(
    binaryDirectory: '/usr/bin',
    workspaceDirectory: '/var/tmp/pdf-tools',
    timeout: 300,
);

$result = $pdf->extractTables($argv[1], workers: 2);
try {
    echo json_encode($result->data(), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
} finally {
    $result->cleanup();
}
```

```sh
php extract.php /data/report.pdf
```

The script prints a JSON array, not the full response with local file paths. If you get `[]`, [inspect the detection stages](2_extraction.md#inspect-a-scan). If the call throws, see [Errors and timeouts](5_errors.md).

The remaining PHP examples use this `$pdf` client.

[Contents](0_start_here.md) · [Next: Table extraction](2_extraction.md)