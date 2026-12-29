# Table extraction

Use `extractTables()` for scans. If you can select and copy text from the cells, try `extractTablesFromTextLayer()` first. It reads the existing text without running OCR. Both methods need visible borders to reconstruct the grid.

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

## Read the table array

For example, one table with a header and two rows looks like this:

```json
[
  {"page": 1, "table": [["Code", "Units"], ["0012", "8"], ["0013", ""]]}
]
```

- Each entry represents one table. Several entries can share a page. A table that continues on another page produces another entry.
- Cells are strings. `"0012"` keeps its leading zeros. `""` means the cell has no readable text. A grid full of empty cells is different from `[]`, which means no tables were exported.
- Merged cells appear once, without placeholders. Rows can have different lengths. Check the row layout before assigning column names.

**Page numbers start at 1.** Text-layer export counts pages in the PDF you pass in. `extractTables()` and `extractTablesDebug()` count only the pages the detector kept. If it kept pages 3 and 7, the result refers to them as 1 and 2. The JSON does not include the original numbers.

## Inspect a scan

Run debug extraction on the same input. This example pauses in a terminal so you can open the files before cleanup.

```php
$result = $pdf->extractTablesDebug('/data/report.pdf');
try {
    foreach ($result->artifacts() as $stage => $path) {
        printf("%s: %s\n", $stage, $path);
    }
    echo "Press Enter to remove these files.\n";
    fgets(STDIN);
} finally {
    $result->cleanup();
}
```

| Artifact | What to check |
|---|---|
| `report` | Which source pages passed detection? How did the extractor read each cell? |
| `pdf` | Does the annotated result match the original grid? |
| `json` | Do the exported rows match `data()`? |

The three files are available even if no pages match (`hasTables() === false`, `data() === []`). A page can pass detection without producing any cells, so check `data()` before importing rows.

By default, debug runs the same extraction as `extractTables($input, 1)`. To inspect only existing PDF words without OCR, use `extractTablesDebug($input, 'native')`. The other diagnostic PDFs are beside the report. Keep this directory private: it contains original pages and discarded readings.

[Contents](0_start_here.md) · [Native export format](https://github.com/mpa12/pdf-tables-to-json/blob/main/docs/9_table_export.md) · [Next: Operations](3_operations.md)