# Operations and options

All nine methods take a readable PDF path (`string $input`) first and return an `OperationResult`. The tables show the remaining arguments in order. Pass named arguments to skip optional parameters.

## Extract tables

| Method | After `$input` | Result |
|---|---|---|
| `extractTables` | `int $workers = 2` (1–32) | Table array and temporary JSON file |
| `extractTablesDebug` | `string $textMode = 'auto'` (`auto` or `native`) | Table array and [debug trace](2_extraction.md#inspect-a-scan) |
| `extractTablesFromTextLayer` | `?string $output = null` | Table array and JSON file, without OCR |

`workers` controls parallelism within one extraction. If several queue jobs run at once, account for the workers each job starts.

## Prepare or inspect a PDF

These six methods take `?string $output = null` second. Omit it for a temporary PDF or supply a new path to keep the PDF. Keep the original: rasterizing pages can remove existing text and vector graphics.

| Method | After `$output` | Purpose |
|---|---|---|
| `enhanceContrast` | `int $threshold = 180` (0–255) | Remove a pale background |
| `denoise` | `int $maxArea = 4` (1–1000), `int $threshold = 245` (1–255) | Remove small isolated marks |
| `deskew` | None | Straighten tilted pages |
| `highlightLines` | None | See which lines the detector recognizes |
| `filterTablePages` | None | Keep pages with detected grids |
| `addTextLayer` | `string $languages = 'rus+eng'` | Make a scan searchable with OCR |

For `languages`, join installed OCR model names with `+`, without spaces. Each name can contain ASCII letters, digits and underscores. PHP checks the format. Install each model on the worker before calling `addTextLayer()`. Only `addTextLayer()` accepts this option. To extract with a specific model, [chain two calls](4_results.md#pass-a-temporary-file-to-another-operation).

## Check whether a PDF was created

`filterTablePages()` creates no file if no page matches, even with an explicit destination. Check the result rather than assuming the path exists.

```php
$result = $pdf->filterTablePages('/data/report.pdf', '/data/selected.pdf');
try {
    echo $result->outputPath() ?? 'No pages matched', PHP_EOL;
} finally {
    $result->cleanup();
}
```

[Contents](0_start_here.md) · [Next: Results and files](4_results.md)