# Errors and timeouts

**English** · [Русский](../ru/reference/error-codes.md)

Invalid constructor settings and out-of-range options such as `workers: 0` throw `InvalidArgumentException`. Once execution begins, the client reports failures through `Mpa12\PdfTablesToJson\Exception\OperationException`. This includes input and output path checks.

```php
use Mpa12\PdfTablesToJson\Exception\OperationException;

try {
    $result = $pdf->extractTables('/data/report.pdf');
} catch (OperationException $e) {
    error_log(sprintf('%s: %s (exit %s)', $e->operation, $e->errorCode, $e->exitCode ?? 'unknown'));
    throw $e;
}

try {
    $tables = $result->data();
} finally {
    $result->cleanup();
}
```

Read `getMessage()` for details. `stdout` can contain document text and `stderr` can include private paths. Keep both out of public error responses. If workspace removal also fails, the exception message includes the cleanup failure.

## Troubleshoot by `errorCode`

| Code | What to check |
|---|---|
| `invalid_request` | Check the worker’s binary directory and [verify debug compatibility](compatibility.md#check-debug-compatibility). |
| `invalid_argument` | Can the worker read the input? Is the destination outside the workspace root with a writable parent? |
| `execution_failed` | Check the executable name, permissions and resolved location under the configured binary directory. Check workspace permissions and free space. |
| `invalid_response` | Check that stdout contains one version-1 JSON response, not log messages. Verify the exit status and that the reported files exist within the allowed paths. |
| `invalid_input` | The native adapter could not read the file. Check whether it disappeared after PHP validated it. |
| `processing_error` | Check the PDF, OCR models, free space and protected stderr for a native worker or publication failure. |
| `output_exists` | Choose a new path. A previous attempt may already have published a file. |
| `timeout` | Compare processing time with the client timeout. Check CPU and memory use with concurrent jobs. |

Native tools can return other codes. The client preserves the code and message from a valid [native error response](https://github.com/mpa12/pdf-tables-to-json/blob/d4991b526739d4d99484743644f1550660bd543b/docs/reference/json-protocol.md).

## Set the worker timeout

Give the job enough time for all its calls plus cleanup. For example, two sequential calls with a 300-second timeout can take 600 seconds before cleanup and application work.

On Linux with `/bin/setsid` and `posix_kill`, the client starts a separate process group and kills remaining group members on timeout. Workers that leave the group can survive. Without these facilities, Symfony stops the main process but descendants may keep running.

Use trusted binaries and restrict write access to the workspace root. The client checks file paths but does not sandbox executables. Use a container or cgroup if you need to stop all descendants together.

[Contents](../README.md) · [Next: Laravel](../integration/laravel.md)
