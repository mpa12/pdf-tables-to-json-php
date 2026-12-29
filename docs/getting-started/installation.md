# Installation

**English** · [Русский](../ru/getting-started/installation.md)

## Install both parts

In your PHP 8.3+ application, run:

```sh
composer require mpa12/pdf-tables-to-json
```

Composer installs the client and Symfony Process. Install the native executables, shared libraries and OCR models separately. Use the [native installation guide](https://github.com/mpa12/pdf-tables-to-json/blob/d4991b526739d4d99484743644f1550660bd543b/docs/getting-started/installation.md) for Debian 12, Ubuntu 24.04 or a source build.

PHP starts the executables directly. If a queue worker runs in a container, install the tools there and mount the input files there too. The client runs local processes, not Docker commands.

## Prepare a private directory

Run this as the account that processes PDFs. Keep the directory outside the web root and deny other users write access.

```sh
mkdir -p -m 700 /var/tmp/pdf-tools
```

Both directories must exist before you create the client. The example uses `/usr/bin`, the Debian package location. For a local build, use the absolute path to `build/bin` instead. The timeout applies to each process and must be a positive, finite number of seconds. It defaults to 300.

[Contents](../README.md) · [Next: Extract your first table](quickstart.md) · [Compatibility](../reference/compatibility.md)
