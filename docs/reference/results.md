# OperationResult

**English** · [Русский](../ru/reference/results.md)

Each successful call returns an `OperationResult` that owns a private workspace. Read temporary files before calling `cleanup()`. PHP arrays and strings you already read remain available afterward.

See the [operation matrix](api.md#operation-matrix) for the fields each method returns and [PHPDoc shapes](api.md#array-shapes) for the nested arrays.

## Choose what to return

| Method | Returns |
|---|---|
| `data()` | Table array, or `[]` if the operation returned no data |
| `hasTables()` | Whether detection kept pages (filter/debug) or export produced tables (fast/text-layer). `null` if the field is absent. |
| `artifacts()` | Map of artifact keys such as `output` or `report` to absolute paths, or `[]` |
| `outputPath()` | The `output` path or `null`. Debug files have separate names. |
| `workspaceDirectory()` | Absolute path to this call's temporary directory |
| `toArray()` | Successful response including status, protocol version, artifacts and any reported `data` and `hasTables` fields |
| `toJson(int $flags = 0)` | Full response as JSON, with `{}` for an empty artifact map |

For a public endpoint, return `data()` if callers only need tables. `toJson()` includes local paths. Use it instead of encoding `toArray()` when the receiver expects the [native JSON protocol](https://github.com/mpa12/pdf-tables-to-json/blob/d4991b526739d4d99484743644f1550660bd543b/docs/reference/json-protocol.md): PHP would encode an empty artifact array as `[]`.

## Keep a file

Supply `output` when the method accepts it. Choose a new path outside the entire workspace root, distinct from the input. Its parent directory must exist and allow writes. For filesystem requirements, see [native output publication](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/json-protocol.md).

Without `output`, copy any files you need before cleanup. Never use a temporary path as the payload for a later queue job.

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

## Pass a temporary file to another operation

To read an English scan, create a searchable PDF with the `eng` model and export its text. Keep the first workspace until the second call finishes.

```php
$searchable = $pdf->addTextLayer('/data/scan.pdf', languages: 'eng');
try {
    $export = $pdf->extractTablesFromTextLayer($searchable->outputPath());
    try {
        $tables = $export->data();
    } finally {
        $export->cleanup();
    }
} finally {
    $searchable->cleanup();
}
```

Each `cleanup()` removes only that result's workspace. You can call it more than once. There is no destructor cleanup. If a call fails, the client tries to remove its workspace before throwing. It never removes your explicit output, so check the destination before retrying.

[Contents](../README.md) · [Read a debug report](debug-report.md) · [Errors and timeouts](error-codes.md)
