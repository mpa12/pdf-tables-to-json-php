<?php

declare(strict_types=1);

$pdf = require __DIR__.'/client.php';

$result = $pdf->extractTables($argv[1]);
try {
    foreach ($result->data() as $index => $entry) {
        foreach ($entry['table'] as $row) {
            $fields = [$entry['page'], $index + 1, ...$row];
            foreach ($fields as $field) {
                if (is_string($field) && preg_match('/^[\s\p{Z}\p{Cf}]*[=+@-]/u', $field)) {
                    throw new RuntimeException('Review possible spreadsheet formulas before exporting.');
                }
            }
            if (fputcsv(STDOUT, $fields, escape: '') === false) {
                throw new RuntimeException('Cannot write CSV.');
            }
        }
    }
} finally {
    $result->cleanup();
}
