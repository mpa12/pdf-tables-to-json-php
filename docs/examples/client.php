<?php

declare(strict_types=1);

use Mpa12\PdfTablesToJson\PdfTablesToJson;

if (PHP_SAPI !== 'cli') {
    exit;
}

require dirname(__DIR__, 2).'/vendor/autoload.php';

if ($argc !== 2 || $argv[1] === '') {
    $argument = basename($argv[0]) === 'batch-processing.php' ? 'directory' : 'input.pdf';
    fwrite(STDERR, "Usage: php {$argv[0]} {$argument}\n");
    exit(2);
}

$workspace = getenv('PDF_TOOLS_WORKSPACE_DIRECTORY');
if ($workspace === false || $workspace === '') {
    fwrite(STDERR, "Set PDF_TOOLS_WORKSPACE_DIRECTORY to a private, writable directory.\n");
    exit(2);
}

return new PdfTablesToJson(
    binaryDirectory: getenv('PDF_TOOLS_BINARY_DIRECTORY') ?: '/usr/bin',
    workspaceDirectory: $workspace,
);
