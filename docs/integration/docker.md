# Run PHP and the tools in Docker

**English** · [Русский](../ru/integration/docker.md)

Install the executables, runtime libraries and OCR models **in the image that runs PHP**. The client starts a local process. A separate CLI container and a shared volume alone are not enough. The web container can be separate if it only enqueues work.

## Worker image

1. Start with a PHP 8.3+ worker image. Follow the [native installation guide](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/getting-started/installation.md) for a matching distribution and architecture. Pin a compatible build. Do not copy just the executables without shared libraries and models.
2. Install the Composer dependencies and application. Run as a non-root account. Create a private workspace owned by that account unless a mount will supply it.
3. Mount inputs read-only where possible. Give the worker a separate writable volume for persistent outputs. Keep that volume outside the workspace root.

For example, if the worker has UID and GID 1000 and the image already contains this checkout, its dependencies and `/usr/bin/pdf_*`, these Compose settings run the sample without exposing the host filesystem:

```yaml
services:
  worker:
    image: your-php-pdf-worker:tested
    working_dir: /app
    user: "1000:1000"
    environment:
      PDF_TOOLS_BINARY_DIRECTORY: /usr/bin
      PDF_TOOLS_WORKSPACE_DIRECTORY: /work
      OMP_THREAD_LIMIT: "1"
    tmpfs:
      - /work:uid=1000,gid=1000,mode=0700,size=512m
    command: ["php", "docs/examples/extract.php", "docs/examples/stock.pdf"]
```

Replace the image and account with your own. The tmpfs size is illustrative: debug traces can be much larger than the input. Memory-backed files count towards container memory. Use private disk storage if necessary. Standalone applications must pass the directories to the constructor; the [example scripts](../examples/client.php) and [Laravel](laravel.md) read the environment for you.

## Verify the running image

Run the [compatibility check](../reference/compatibility.md#check-debug-compatibility) inside the container with its normal user and mounts. Check the actual input path inside the container rather than a host path. After a successful call, the workspace root should be empty when no other calls are active.

The repository's own [Compose service](../../compose.yaml) is only for [development and tests](../development/README.md#run-checks-in-docker). It has no OCR tools.

[Contents](../README.md) · [Production checklist](production.md)
