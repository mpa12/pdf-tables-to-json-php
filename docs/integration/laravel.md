# Laravel

**English** · [Русский](../ru/integration/laravel.md)

[Install the PHP package and native tools](../getting-started/installation.md) on every host that processes PDFs. Laravel discovers `PdfToolsServiceProvider` and registers the same PHP client as a singleton.

## Configure the worker

Set these variables in the application’s `.env` for a Debian package installation:

```dotenv
PDF_TOOLS_BINARY_DIRECTORY=/usr/bin
PDF_TOOLS_WORKSPACE_DIRECTORY=/var/tmp/pdf-tools
PDF_TOOLS_TIMEOUT=300
```

Without overrides, the client uses `/usr/local/bin`, `storage_path('app/pdf-tools')` and 300 seconds. Create the workspace root before resolving the client. Check write access as the queue worker, not just as the deployment account.

To edit the defaults, publish the [configuration file](../../config/pdf-tools.php). Skip this step if you use `.env`:

```sh
php artisan vendor:publish --tag=pdf-tools-config
```

If the application caches configuration, run `php artisan config:cache` after changes. Restart long-running workers: the singleton reads configuration when Laravel first resolves it.

## Inject the client into a job

Pass a path the worker can read. Laravel injects the client into `handle()`. Set the [job timeout](../reference/error-codes.md#set-the-worker-timeout) above the total processing time.

```php
use Mpa12\PdfTablesToJson\PdfTablesToJson;

class ImportTables implements \Illuminate\Contracts\Queue\ShouldQueue
{
    public function __construct(public string $path) {}

    public function handle(PdfTablesToJson $pdf): void
    {
        $result = $pdf->extractTables($this->path);
        try {
            foreach ($result->data() as $entry) {
                // Store $entry['page'] and $entry['table'] in your application.
            }
        } finally {
            $result->cleanup();
        }
    }
}
```

## Use the facade instead

The facade lives in the `Laravel` namespace. Alias it to distinguish it from the injectable class.

```php
use Mpa12\PdfTablesToJson\Laravel\PdfTablesToJson as PdfTools;

$result = PdfTools::extractTables('/data/report.pdf', workers: 2);
try {
    $tables = $result->data();
} finally {
    $result->cleanup();
}
```

[Contents](../README.md) · [Production and queues](production.md#queue-workers)
