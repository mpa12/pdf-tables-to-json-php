# Run the PHP examples

**English** · [Русский](../ru/examples/README.md)

From the PHP repository root, run `composer install` and [install the native tools](../getting-started/installation.md). Set the paths in your shell. These scripts use [client.php](client.php), not Laravel or a `.env` loader.

```sh
export PDF_TOOLS_BINARY_DIRECTORY=/usr/bin
export PDF_TOOLS_WORKSPACE_DIRECTORY="$(mktemp -d)"
php docs/examples/extract.php docs/examples/stock.pdf
php docs/examples/debug.php docs/examples/stock.pdf
php docs/examples/export-csv.php docs/examples/stock.pdf
```

| Script | Output |
|---|---|
| [extract.php](extract.php) | Table JSON on stdout, without paths |
| [debug.php](debug.php) | Interactive: lists paths and waits for Enter before cleanup. Noninteractive: writes the full report on stdout. Redirect to a **new private file** to keep it. |
| [export-csv.php](export-csv.php) | [CSV](../guides/exporting-tables.md) with page and table numbers before each row |
| [batch-processing.php](batch-processing.php) | One JSON line per successful PDF, with filename and tables. Failures go to stderr; exit status 1 if any extraction failed. |

```sh
php docs/examples/batch-processing.php /data/reports
```

Use a trusted directory of PDFs. Batch processing skips links and subdirectories and cleans up one file before starting the next. The order depends on the filesystem. Check the exit status before accepting any redirected output. Remove the empty workspace root with `rmdir "$PDF_TOOLS_WORKSPACE_DIRECTORY"` when finished.

## From a scan to a JSON value

[Download the scan](stock.pdf) · [Final PDF](19_final_result.pdf) · [Table JSON](20_result.json) · [Full debug report](report.json)

How many individual pens are in stock? The answer is **360**, not 36. To check a value like this, first verify the column boundaries, then check the text the extractor read.

Use the [first extraction script](../getting-started/quickstart.md#print-the-tables) with `stock.pdf`. This synthetic scan has one page, no selectable text and one table. The images below are previews of the input and the actual debug files.

| Original scan | Detected cells (`11_table_cells.pdf`) |
|---|---|
| ![Stock table with columns Item, Boxes and Units](../assets/stock.png) | ![Four rows and three columns, with the value 360 in cell R3C3](../assets/cells.png) |

In this example, the box count is `$tables[0]['table'][2][1]` and the unit count is `$tables[0]['table'][2][2]`, where `$tables = $result->data()`.

| Final PDF (`artifacts()['pdf']`) | Exported rows |
|---|---|
| ![Reconstructed grid with 36 boxes and 360 units on the Pens row](../assets/result.png) | `Item` · `Boxes` · `Units`<br>`Folders` · `24` · `120`<br>`Pens` · `36` · `360`<br>`Clips` · `48` · `960` |

For this scan, `extractTables()` and `extractTablesDebug()` returned the same [expected array](20_result.json) from `data()`.

## Trace one cell

The example looks up `R3C3` in the [sample report](report.json) and uses the [native export indexes](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/debug-report.md#from-a-source-page-to-a-value) to find its value in `data()`.

With the [configured client](../getting-started/quickstart.md#print-the-tables) and `stock.pdf` next to your script:

```php
$result = $pdf->extractTablesDebug(__DIR__.'/stock.pdf');
try {
    $report = json_decode(file_get_contents($result->artifacts()['report']), true, flags: JSON_THROW_ON_ERROR);
    $table = $report['pages'][0]['tables'][0];
    foreach ($table['cells'] as $cell) {
        if ($cell['id'] !== 'R3C3' || $cell['exportPosition'] === null) {
            continue;
        }
        [$row, $column] = $cell['exportPosition'];
        $value = $result->data()[$table['exportIndex']]['table'][$row][$column];
        printf("%s: %s → %s\n", $cell['id'], $cell['finalText'], $value);
    }
} finally {
    $result->cleanup();
}
```

This prints `R3C3: 360 → 360`. Agreement means the value reached the JSON unchanged, not that OCR was correct. Compare it with the original scan.

For a different PDF, [map the tables to their source pages](../reference/debug-report.md#map-tables-to-source-pages). For a discrepancy with the scan, use the [native troubleshooting guide](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/guides/visual-debugging.md) before calling `cleanup()`.

The sample uses synthetic data. Do not publish reports from private documents.

[Contents](../README.md) · [Read a debug report in PHP](../reference/debug-report.md)
