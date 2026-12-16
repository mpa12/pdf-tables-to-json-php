# Results and files

Each successful call returns an `OperationResult` that owns a private workspace. Read temporary files before calling `cleanup()`. PHP arrays and strings you already read remain available afterward.

## Choose what to return

| Method | Returns |
|---|---|
| `data()` | Table array, or `[]` if the operation returned no data |
| `hasTables()` | Whether detection kept pages (filter/debug) or export produced tables (fast/text-layer). `null` if the field is absent. |
| `artifacts()` | Map of artifact keys such as `output` or `rotated` to absolute paths, or `[]` |
| `outputPath()` | The `output` path or `null`. Debug files have separate names. |
| `workspaceDirectory()` | Absolute path to this call's temporary directory |
| `toArray()` | Successful response including status, protocol version, artifacts and any reported `data` and `hasTables` fields |
| `toJson(int $flags = 0)` | Full response as JSON, with `{}` for an empty artifact map |

For a public endpoint, return `data()` if callers only need tables. `toJson()` includes local paths. Use it instead of encoding `toArray()` when the receiver expects the [native JSON protocol](https://github.com/mpa12/pdf-tables-to-json/blob/main/docs/3_cli_json_protocol.md): PHP would encode an empty artifact array as `[]`.

## Keep a file

Supply `output` when the method accepts it. Choose a new path outside the entire workspace root, distinct from the input. Its parent directory must exist and allow writes. The native tools use hard links to publish files atomically and refuse to replace an existing destination.

Without `output`, copy any files you need before cleanup. Never use a temporary path as the payload for a later queue job.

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

[Contents](0_start_here.md) · [Next: Errors and timeouts](5_errors.md)