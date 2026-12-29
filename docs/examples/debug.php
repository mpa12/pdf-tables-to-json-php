<?php

declare(strict_types=1);

$pdf = require __DIR__.'/client.php';

$result = $pdf->extractTablesDebug($argv[1]);
try {
    $files = $result->artifacts();
    if (stream_isatty(STDIN) && stream_isatty(STDOUT)) {
        foreach ($files as $name => $path) {
            fwrite(STDERR, "{$name}: {$path}\n");
        }
        fwrite(STDERR, "Press Enter to remove the trace.\n");
        fgets(STDIN);
    } elseif (readfile($files['report']) === false) {
        throw new RuntimeException('Cannot read the debug report.');
    }
} finally {
    $result->cleanup();
}
