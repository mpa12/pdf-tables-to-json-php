# Choose a PHP extraction method

**English** · [Русский](../ru/guides/extraction.md)

Use the [configured client](../getting-started/quickstart.md#print-the-tables). Each call returns an [OperationResult](../reference/results.md). For the underlying recognition rules, see the native [text modes](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/cli.md#text-modes) and [text-layer guide](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/guides/text-layer.md).

| Task | PHP call | Read from the result |
|---|---|---|
| Extract tables | `$pdf->extractTables($input, workers: 2)` | `data()` |
| Export existing text without OCR | `$pdf->extractTablesFromTextLayer($input)` | `data()` or `outputPath()` |
| Inspect existing text in a debug run | `$pdf->extractTablesDebug($input, textMode: 'native')` | `data()` and `artifacts()` |
| Save a searchable PDF | `$pdf->addTextLayer($input, languages: 'eng')` | `outputPath()` |

## Export without OCR

Choose a new filename in an existing directory. The JSON file survives cleanup.

```php
$result = $pdf->extractTablesFromTextLayer('/data/report.pdf', '/data/tables.json');
try {
    foreach ($result->data() as $entry) {
        printf("Page %d: %d rows\n", $entry['page'], count($entry['table']));
    }
} finally {
    $result->cleanup();
}
```

## Several tables on one page

Each entry is a table, not a page. Group by `page` without replacing earlier entries:

```php
$result = $pdf->extractTables($input);
try {
    $byPage = [];
    foreach ($result->data() as $entry) {
        $byPage[$entry['page']][] = $entry['table'];
    }
} finally {
    $result->cleanup();
}
```

Before using the array keys as original PDF page numbers, check the [native page numbering rules](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/json-output.md#page-numbering) or [build a source-page map](../reference/debug-report.md#map-tables-to-source-pages).

## Make an English scan searchable

With the [configured client](../getting-started/quickstart.md), choose a new destination outside the workspace:

```php
$result = $pdf->addTextLayer('/data/scan.pdf', '/data/searchable.pdf', languages: 'eng');
try {
    echo $result->outputPath(), PHP_EOL;
} finally {
    $result->cleanup();
}
```

`extractTables()` does not accept a language argument. To use the PDF as an intermediate result instead of saving it, [chain the two calls](../reference/results.md#pass-a-temporary-file-to-another-operation).

[Contents](../README.md) · [PHP parameters](../reference/api.md#allowed-values) · [Validate and export tables](exporting-tables.md)
