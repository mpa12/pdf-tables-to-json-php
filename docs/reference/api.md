# PHP API and native contract

**English** · [Русский](../ru/reference/api.md)

[Signatures](#public-signatures) · [Options](#allowed-values) · [Operation matrix](#operation-matrix) · [Array shapes](#array-shapes) · [Invariants](#invariants) · [Tests](../development/README.md#source-and-test-map)

## Public signatures

The client lives in `Mpa12\PdfTablesToJson`. All nine methods take a readable PDF path and return an `OperationResult`. Use named arguments to skip optional parameters.

### [PdfTablesToJson](../../src/PdfTablesToJson.php)

```php
public function __construct(string $binaryDirectory, string $workspaceDirectory, float $timeout = 300)

public function extractTables(string $input, int $workers = 2): OperationResult
public function extractTablesDebug(string $input, string $textMode = 'auto'): OperationResult
public function extractTablesFromTextLayer(string $input, ?string $output = null): OperationResult
public function enhanceContrast(string $input, ?string $output = null, int $threshold = 180): OperationResult
public function denoise(string $input, ?string $output = null, int $maxArea = 4, int $threshold = 245): OperationResult
public function deskew(string $input, ?string $output = null): OperationResult
public function highlightLines(string $input, ?string $output = null): OperationResult
public function filterTablePages(string $input, ?string $output = null): OperationResult
public function addTextLayer(string $input, ?string $output = null, string $languages = 'rus+eng'): OperationResult
```

The [Laravel facade](../integration/laravel.md#use-the-facade-instead) forwards the same nine calls to the bound client. It does not expose a second set of options.

### [OperationResult](../../src/OperationResult.php)

The client constructs results. The constructor and `Workspace` are internal.

```php
public function data(): array
public function artifacts(): array
public function hasTables(): ?bool
public function outputPath(): ?string
public function workspaceDirectory(): string
public function toArray(): array
public function jsonSerialize(): array
public function toJson(int $flags = 0): string
public function cleanup(): void
```

### [Exception\OperationException](../../src/Exception/OperationException.php)

Extends `RuntimeException`. The operation is the **executable name**, not the PHP method name. Use `$e->errorCode`, not `$e->getCode()`, for the [failure code](error-codes.md#troubleshoot-by-errorcode).

```php
public function __construct(
    public readonly string $operation,
    public readonly string $errorCode,
    string $message,
    public readonly string $stdout = '',
    public readonly string $stderr = '',
    public readonly ?int $exitCode = null,
    ?\Throwable $previous = null,
)
```

## Allowed values

| Argument | PHP validation |
|---|---|
| `timeout` | Positive, finite seconds per call |
| `workers` | 1–32 per extraction; account for [queue concurrency](../integration/production.md#budget-time-and-memory) |
| `textMode` | `auto` or `native`, debug only |
| `threshold` | 0–255 for `enhanceContrast()`, 1–255 for `denoise()` |
| `maxArea` | 1–1000 for `denoise()` |
| `languages` | Model names joined with `+`; ASCII letters, digits and underscores only. Install each model on the worker. |
| `output` | `null` for a temporary file or a [new destination](results.md#keep-a-file) |

## Operation matrix

Use this map to find the executable behind a PHP method and the keys to read from `artifacts()`. The last two columns describe the PHP getters with the [compatible binaries](compatibility.md). For request fields and response envelopes, see the [native JSON protocol](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/json-protocol.md).

| PHP method | Executable | `options` keys sent by PHP | Artifact keys and contents | `data()` | `hasTables()` |
|---|---|---|---|---|---|
| `extractTables` | `pdf_extract_tables` | `workers` | `output` JSON | Tables | Nonempty data |
| `extractTablesDebug` | `pdf_extract_tables_debug` | `textMode` | `report` JSON, `pdf` final PDF, `json` table JSON | Tables | Kept any pages |
| `extractTablesFromTextLayer` | `pdf_extract_tables_from_text_layer` | — | `output` JSON | Tables | Nonempty data |
| `enhanceContrast` | `pdf_enhance_contrast` | `threshold` | `output` PDF | `[]` | `null` |
| `denoise` | `pdf_denoise` | `maxArea`, `threshold` | `output` PDF | `[]` | `null` |
| `deskew` | `pdf_deskew` | — | `output` PDF | `[]` | `null` |
| `highlightLines` | `pdf_highlight_lines` | — | `output` PDF | `[]` | `null` |
| `filterTablePages` | `pdf_filter_table_pages` | — | `output` PDF if any pages were kept, otherwise none | `[]` | Kept any pages |
| `addTextLayer` | `pdf_add_text_layer` | `languages` | `output` PDF | `[]` | `null` |

`extractTables()` and `extractTablesDebug()` do not accept `output`. Copy their artifacts before cleanup if you need to keep them.

## Array shapes

PHPDoc notation for `data()` and `toArray()` with the native tools:

```php
/**
 * @phpstan-type TableEntry array{page: positive-int, table: list<list<string>>}
 * @phpstan-type Tables list<TableEntry>
 * @phpstan-type Success array{
 *     protocolVersion: 1,
 *     status: 'ok',
 *     data?: Tables,
 *     artifacts: array<string, string>,
 *     hasTables?: bool
 * }
 */
```

- `data()` returns `Tables`. It returns `[]` for both absent and empty `data`. Use `array_key_exists('data', $result->toArray())` to distinguish them.
- `artifacts()` returns the `artifacts` map from `Success`. Values are canonical absolute paths. `jsonSerialize()` changes only this map to an object, so `toJson()` emits `{}` for an empty map. An absent `hasTables` becomes `null` only in the getter.
- The client returns the table entries without remapping them. See the [native JSON reference](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/json-output.md) for page numbers, cell order and merged cells.

These shapes describe native output. The PHP client checks the envelope, operation requirements and file paths, **not** every nested cell, row or page number. It requires `data` for fast and text-layer export but does not require `hasTables` or an implicit JSON path for those two calls. Check nullable getters when handling alternate adapters.

## Invariants

1. **Process:** PHP resolves a fixed executable inside the configured binary directory and launches it without a shell.
2. **Response:** the client checks the exit code against the [native response](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/json-protocol.md#response). Malformed or inconsistent responses raise `OperationException` with `errorCode` set to `invalid_response`.
3. **Empty results:** `filterTablePages()` with `false` has no artifacts and creates no destination. Debug always returns all three files. Debug `false` requires `data: []`; `true` can also accompany `[]`. Check `data()` before importing rows.
4. **Paths:** artifacts must resolve to readable files inside this call's workspace or the exact explicit destination. A destination must differ from the input, lie outside the entire workspace root and have a writable parent. Native publication refuses to replace existing files.
5. **Lifetime:** after success, use `try`/`finally` and `cleanup()` for each result. Cleanup is idempotent and preserves explicit outputs. On failure the client attempts workspace cleanup before throwing. There is no destructor cleanup.
6. **Failures:** invalid constructor settings and option values throw `InvalidArgumentException`. Execution failures, including path validation, throw `OperationException`. Never return raw diagnostic streams or local paths to public callers.

[Contents](../README.md) · [Results and files](results.md) · [Change the contract](../development/README.md#change-the-contract)
