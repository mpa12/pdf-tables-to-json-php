# PDF tables to JSON for PHP

**English** · [Русский](ru/README.md)

[Install the client](getting-started/installation.md) · [Extract your first table](getting-started/quickstart.md) · [Run the examples](examples/README.md) · [PHP API](reference/api.md) · [FAQ](faq.md)

Use these guides to call the tools from PHP and Laravel. If you are evaluating a document, check [which PDFs the native tools support](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/README.md#will-it-work-on-my-pdf) first.

## PHP guides

| Task | Guide |
|---|---|
| Choose a method or set the OCR language | [Extraction](guides/extraction.md) |
| Keep a file or pass it to another call | [Results and cleanup](reference/results.md#keep-a-file) |
| Check a value against the source PDF | [Read a debug report](reference/debug-report.md) · [Trace a cell](examples/README.md#trace-one-cell) |
| Import rows or write CSV | [Validate and export tables](guides/exporting-tables.md) |
| Deploy the client | [Laravel](integration/laravel.md) · [Docker](integration/docker.md) · [Production and queues](integration/production.md) |

## PHP reference

- [Signatures and options](reference/api.md) · [Operation matrix](reference/api.md#operation-matrix) · [Array shapes](reference/api.md#array-shapes)
- [OperationResult](reference/results.md) · [Errors and timeouts](reference/error-codes.md) · [Compatibility](reference/compatibility.md)
- [Development and tests](development/README.md)

## Native documentation

- [Extraction stages](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/guides/how-it-works.md) · [Visual troubleshooting](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/guides/visual-debugging.md) · [Native FAQ](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/faq.md)
- [Table JSON and page numbering](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/json-output.md) · [Trace files and report fields](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/debug-report.md) · [JSON protocol](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/json-protocol.md)
