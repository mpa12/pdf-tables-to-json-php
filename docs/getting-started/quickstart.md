# Extract your first table

**English** · [Русский](../ru/getting-started/quickstart.md)

[Install both parts](installation.md) first. Download [stock.pdf](../examples/stock.pdf) and save it next to `vendor/`. This one-page scan contains a stock list. The example uses `/usr/bin` and `/var/tmp/pdf-tools`; change these paths to match your installation.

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
php extract.php stock.pdf
```

The script prints a JSON array, not the full response with local file paths. If you get `[]`, [inspect the debug files](../reference/debug-report.md#inspect-the-temporary-files). If the call throws, see [Errors and timeouts](../reference/error-codes.md).

## Check the result

Expect one table, including its header. The third row says 36 boxes of pens and 360 individual units:

```json
[
  {"page": 1, "table": [
    ["Item", "Boxes", "Units"],
    ["Folders", "24", "120"],
    ["Pens", "36", "360"],
    ["Clips", "48", "960"]
  ]}
]
```

The numbers are strings. Read `$result->data()` before cleanup and keep the array if you need it later. The other guides reuse this `$pdf` client.

[Contents](../README.md) · [Run the scripts from a checkout](../examples/README.md) · [Choose an extraction method](../guides/extraction.md)
