# Production and queues

**English** · [Русский](../ru/integration/production.md)

## Before accepting documents

- Pin the application dependencies and [compatible binaries](../reference/compatibility.md). Test permissions, environment, mounts and subprocess execution as the PHP-FPM or queue user.
- Keep uploads, workspaces and results outside the web root. Protect the binary directory from writes. Use a private workspace per service account and a filesystem supporting hard links for persistent outputs.
- Limit uploads and concurrency. The client checks paths but does not sandbox PDF processing. Use a container or cgroup for resource limits.

## Queue workers

1. Save uploads in private storage. Queue a document ID or durable path, never a temporary artifact. Resolve a local input path on the worker.
2. [Inject the client into the job](laravel.md#inject-the-client-into-a-job). [Validate the rows](../guides/exporting-tables.md) before importing. Copy any files needed for review before calling `cleanup()` in `finally`.
3. Make retries safe: store rows and mark the document complete in one transaction. Check for an existing destination before retrying. `output_exists` alone does not prove the import succeeded.
4. Log the operation, error code and duration. Keep stdout, stderr, local paths and debug traces out of public logs.

## Budget time and memory

The client timeout applies **per native call**. Two sequential 300-second calls can occupy 600 seconds before application work and cleanup. For example, if 60 seconds covers that extra work, allow more than 660 seconds for the job. Set the queue's retry or visibility window longer than the job timeout so another worker does not start the same job while it is still running.

`extractTables($input, workers: 2)` configures one call, not the queue. Four concurrent PHP jobs can request up to eight page workers. Start with one job and check available memory before increasing concurrency. Monitor the whole container: PHP memory counters exclude the child processes. See [native CPU and memory settings](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/cli.md#cpu-and-memory).

## After an interrupted job

A killed PHP process cannot run `finally`. Drain or stop the affected workers, verify no native descendants are using the workspace, then inspect the service's private root. Remove only directories positively identified as abandoned by that service. Do not rely on age alone, follow symlinks or empty a shared root while jobs are active. Never put durable outputs under this root.

[Contents](../README.md) · [Errors and timeouts](../reference/error-codes.md) · [Docker](docker.md)
