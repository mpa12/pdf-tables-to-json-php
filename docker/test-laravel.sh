#!/bin/sh
set -eu

workspace=$(mktemp -d)
trap 'rm -rf "$workspace"' EXIT

cp composer.json composer.lock "$workspace/"
composer --working-dir="$workspace" require --dev 'laravel/framework:^12.0' \
    --with-all-dependencies --prefer-dist --no-interaction --no-progress
export PDF_TOOLS_AUTOLOAD="$workspace/vendor/autoload.php"
if [ "${1:-}" = --coverage ]; then
    XDEBUG_MODE=coverage php -d zend_extension=xdebug vendor/bin/phpunit \
        --coverage-cobertura coverage/cobertura.xml --coverage-text --only-summary-for-coverage-text
else
    composer test:laravel
fi
