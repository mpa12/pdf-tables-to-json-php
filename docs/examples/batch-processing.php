<?php

declare(strict_types=1);

use Mpa12\PdfTablesToJson\Exception\OperationException;

$pdf = require __DIR__.'/client.php';

if (! is_dir($argv[1]) || ! is_readable($argv[1])) {
    fwrite(STDERR, "Expected a readable directory.\n");
    exit(2);
}

$failed = false;
foreach (new DirectoryIterator($argv[1]) as $file) {
    if ($file->isLink() || ! $file->isFile() || strtolower($file->getExtension()) !== 'pdf') {
        continue;
    }

    $name = $file->getFilename();
    try {
        $result = $pdf->extractTables($file->getPathname());
    } catch (OperationException $e) {
        fwrite(STDERR, json_encode(['file' => $name, 'error' => $e->errorCode], JSON_THROW_ON_ERROR).PHP_EOL);
        $failed = true;

        continue;
    }

    try {
        echo json_encode(['file' => $name, 'tables' => $result->data()], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), PHP_EOL;
    } finally {
        $result->cleanup();
    }
}

exit($failed ? 1 : 0);
