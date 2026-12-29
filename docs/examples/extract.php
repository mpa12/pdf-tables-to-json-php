<?php

declare(strict_types=1);

$pdf = require __DIR__.'/client.php';

$result = $pdf->extractTables($argv[1]);
try {
    echo json_encode($result->data(), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
} finally {
    $result->cleanup();
}
