<?php

declare(strict_types=1);

$autoload = getenv('PDF_TOOLS_AUTOLOAD') ?: __DIR__.'/../vendor/autoload.php';
if (! is_file($autoload)) {
    throw new RuntimeException('Install package dependencies or set PDF_TOOLS_AUTOLOAD explicitly to a Composer autoloader containing symfony/process.');
}
require $autoload;
// Prefer this checkout, even when dependencies come from another application.
spl_autoload_register(static function (string $class): void {
    $testPrefix = 'Mpa12\\PdfTablesToJson\\Tests\\';
    if (str_starts_with($class, $testPrefix)) {
        require __DIR__.'/'.str_replace('\\', '/', substr($class, strlen($testPrefix))).'.php';

        return;
    }
    $prefix = 'Mpa12\\PdfTablesToJson\\';
    if (str_starts_with($class, $prefix)) {
        require __DIR__.'/../src/'.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
    }
}, true, true);
