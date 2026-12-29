# Compatibility

**English** · [Русский](../ru/reference/compatibility.md)

- PHP 8.3+ and Symfony Process `^7.4` or `^8.0`. Symfony 8 requires PHP 8.4+. Composer uses the consuming application's platform settings, not this checkout's PHP 8.3 pin.
- Laravel is optional. [CI](../../.github/workflows/ci.yml) tests the integration with Laravel 12.
- [Install all nine executables](../getting-started/installation.md) from a matching build with the v1 JSON adapter and OCR models.

## Check debug compatibility

Run the [example setup](../examples/README.md) as the PHP worker account, then check both methods:

```sh
php docs/examples/extract.php docs/examples/stock.pdf
php docs/examples/debug.php docs/examples/stock.pdf
```

Compare the first result with the [expected rows](../examples/20_result.json). In a terminal, the second script lists `report`, `pdf` and `json` paths. Inspect them before pressing Enter. When redirected, it prints the report instead.

`Unknown option for pdf_extract_tables_debug: textMode` means the executable is incompatible. PHP sends `auto` even when you omit the argument. Check the configured binary directory, update the binaries and client together, then restart long-running workers.
