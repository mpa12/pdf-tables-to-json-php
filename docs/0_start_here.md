# PDF tables to JSON for PHP

Use `mpa12/pdf-tables-to-json` to read tables from PDFs with visible cell borders. The PHP client runs local tools that detect grids, recognize text and return rows of strings. Borderless tables may go undetected.

## Choose a starting point

| Your PDF or task | Method | What to read |
|---|---|---|
| A scan or a mix of scans and text | `extractTables()` | [Install the tools and run your first extraction](1_installation.md) |
| A PDF with selectable text | `extractTablesFromTextLayer()` | [Export without OCR](2_extraction.md) |
| Missing tables or unreadable cells | `extractTablesDebug()` | [Inspect intermediate PDFs](2_extraction.md#inspect-a-scan) |
| A searchable PDF or just the pages with grids | `addTextLayer()` or `filterTablePages()` | [Choose an operation and its options](3_operations.md) |

## Integration guides

- [4. Results and files](4_results.md) — read the table array, keep an output file or pass it to another operation.
- [5. Errors and timeouts](5_errors.md) — distinguish invalid arguments from native failures and check the worker environment.
- [6. Laravel](6_laravel.md) — configure the service provider and use the client in a job.
- [7. Development](7_development.md) — trace a request and run the contract tests without OCR dependencies.

Each successful call creates temporary files. Read or copy what you need, then call `cleanup()` in a `finally` block. An empty table list is a successful result too.

For the algorithms and CLI commands, see the [native developer guide](https://github.com/mpa12/pdf-tables-to-json/blob/main/docs/0_start_here.md).