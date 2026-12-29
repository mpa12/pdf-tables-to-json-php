# Read a debug report in PHP

**English** · [Русский](../ru/reference/debug-report.md)

## Inspect the temporary files

With the [example environment](../examples/README.md) configured, run:

```sh
php docs/examples/debug.php docs/examples/stock.pdf
```

In a terminal, open the printed paths before pressing Enter. When redirected, the script writes the report to stdout and cleans up immediately. Keep the report private. The [native visual guide](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/guides/visual-debugging.md) explains what to inspect; use the paths returned by PHP instead of the CLI output directory.

In application code, use `$result->artifacts()['report']`, not `outputPath()` or `toJson()`. The latter serializes the PHP result, not the file contents. See the [native report reference](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/debug-report.md) for field definitions and trace files.

## Map tables to source pages

Use the report and table array from **the same call**. With the [configured client](../getting-started/quickstart.md#print-the-tables) and a PDF path in `$input`:

```php
$result = $pdf->extractTablesDebug($input);
try {
    $report = json_decode(file_get_contents($result->artifacts()['report']), true, flags: JSON_THROW_ON_ERROR);
    $bySourcePage = [];
    $tables = $result->data();
    foreach ($report['pages'] as $page) {
        if (! $page['kept']) {
            continue;
        }
        foreach ($page['tables'] as $table) {
            if ($table['exportIndex'] !== null) {
                $bySourcePage[$page['sourcePage']][] = $tables[$table['exportIndex']]['table'];
            }
        }
    }
} finally {
    $result->cleanup();
}
```

`$bySourcePage` now groups exported tables by original PDF page. It omits pages without exports. For the [stock sample](../examples/README.md#trace-one-cell), `$bySourcePage[1][0][2][2]` contains `"360"`.

[Contents](../README.md) · [Sample report](../examples/report.json) · [Keep a file](results.md#keep-a-file)
