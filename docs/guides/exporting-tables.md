# Validate and export tables

**English** · [Русский](../ru/guides/exporting-tables.md)

## Find a table by its header

Use the [stock example](../examples/README.md) with `$tables = $result->data()`. A page can contain several unrelated tables. Only accept the expected header and validate the shape of every row before mapping columns.

```php
$items = [];
foreach ($tables as $entry) {
    $rows = $entry['table'];
    if (($rows[0] ?? null) !== ['Item', 'Boxes', 'Units']) {
        continue;
    }
    foreach (array_slice($rows, 1) as $row) {
        if (count($row) !== 3 || trim($row[0]) === ''
            || ! preg_match('/^[0-9]+$/D', $row[1]) || ! preg_match('/^[0-9]+$/D', $row[2])) {
            throw new UnexpectedValueException('Review the source row before import.');
        }
        $items[] = ['page' => $entry['page'], 'item' => $row[0], 'boxes' => $row[1], 'units' => $row[2]];
    }
}
```

Expect three items. If no header matches, review the document before importing. Keep identifiers as strings to preserve leading zeros. A valid row shape does not guarantee that the values are correct.

## Save CSV

After [configuring the scripts](../examples/README.md), use a fresh directory. Check the exit status before accepting the file: redirection creates it even if extraction fails.

```sh
out=$(mktemp -d) &&
  php docs/examples/export-csv.php docs/examples/stock.pdf > "$out/stock.csv" &&
  printf '%s\n' "$out/stock.csv"
```

```csv
1,1,Item,Boxes,Units
1,1,Folders,24,120
1,1,Pens,36,360
1,1,Clips,48,960
```

The first two fields are the retained page and one-based table number across the document. The script keeps the remaining cells as returned, including ragged rows. Import as **text**, with formula evaluation disabled. The [example](../examples/export-csv.php) rejects common formula prefixes, including negative values, rather than silently changing them. It is not a universal spreadsheet sanitizer. Prefer JSON for untrusted input.

[Contents](../README.md) · [PHP array shapes](../reference/api.md#array-shapes) · [Batch processing](../examples/batch-processing.php)
