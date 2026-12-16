#!/bin/sh
set -eu

workspace=$(mktemp -d)
trap 'rm -rf "$workspace"' EXIT

cp composer.json composer.lock "$workspace/"
composer --working-dir="$workspace" require --dev 'laravel/framework:^12.0' \
    --with-all-dependencies --prefer-dist --no-interaction --no-progress
PDF_TOOLS_AUTOLOAD="$workspace/vendor/autoload.php" composer test:laravel
