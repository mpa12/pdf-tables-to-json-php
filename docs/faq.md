# PHP client FAQ

**English** · [Русский](ru/faq.md)

**Does Composer install everything?** No. It installs the PHP client and Symfony Process. [Install the binaries, libraries and OCR models](getting-started/installation.md) separately.

**Why does it work in my terminal but not in PHP-FPM?** Compare the service account, environment, paths, mounts and process permissions. [Production checklist](integration/production.md).

**Why does `data()` return `[]`?** The getter uses the same default for absent and empty data. Use `array_key_exists('data', $result->toArray())` to distinguish them. Check which fields your [method returns](reference/api.md#operation-matrix).

**Can I pass `textMode` or `languages` to `extractTables()`?** No. Only `extractTablesDebug()` accepts `textMode` and only `addTextLayer()` accepts `languages`. [Compare the PHP calls](guides/extraction.md).

**How can I match a result to the original page?** [Build a page map in PHP](reference/debug-report.md#map-tables-to-source-pages) from the debug result.

**When should I call `cleanup()`?** After reading or copying the files, in `finally`. There is no destructor cleanup. Repeated calls are safe and [explicit outputs survive](reference/results.md#keep-a-file).

**Why is `outputPath()` null?** Debug uses `report`, `pdf` and `json`. A filter with no matching pages creates no file. [Result fields](reference/results.md).

**Why is a Laravel worker still using old paths?** Refresh cached configuration and [restart the worker](integration/laravel.md#configure-the-worker). The client is a singleton.

**How should I set Laravel timeouts?** [Allow time for every call and cleanup](integration/production.md#budget-time-and-memory). The queue retry window must exceed the job timeout.

[Contents](README.md)
