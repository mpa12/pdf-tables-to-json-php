<?php

declare(strict_types=1);

namespace Mpa12\PdfTablesToJson\Tests\Integration;

use Mpa12\PdfTablesToJson\Exception\OperationException;
use Mpa12\PdfTablesToJson\Tests\Support\FilesystemTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class PdfTablesToJsonProtocolTest extends FilesystemTestCase
{
    #[DataProvider('emptyOperations')]
    public function test_accepts_empty_result(string $method): void
    {
        [$client, $input] = $this->fixture('empty');
        $result = $client->$method($input);
        self::assertSame([], $result->data(), 'Empty data');
        self::assertSame($method === 'extractTablesFromTextLayer' ? null : false, $result->hasTables(), 'Empty table flag');
        self::assertSame($method === 'extractTablesDebug' ? ['report', 'pdf', 'json'] : [], array_keys($result->artifacts()), 'Exact empty artifact keys');
        self::assertNull($result->outputPath(), 'No output');
    }

    public static function emptyOperations(): iterable
    {
        foreach (['filterTablePages', 'extractTablesDebug', 'extractTablesFromTextLayer'] as $method) {
            yield $method => [$method];
        }
    }

    public function test_debug_can_retain_a_page_without_exporting_cells(): void
    {
        [$client, $input] = $this->fixture('retainedempty');
        $result = $client->extractTablesDebug($input);
        self::assertTrue($result->hasTables());
        self::assertSame([], $result->data());
        self::assertSame(['report', 'pdf', 'json'], array_keys($result->artifacts()));
    }

    #[DataProvider('invalidResponses')]
    public function test_rejects_failed_or_invalid_response_and_cleans_workspace(string $mode): void
    {
        [$client, $input] = $this->fixture($mode);
        $debug = str_contains($mode, 'debug');
        try {
            $debug ? $client->extractTablesDebug($input) : $client->deskew($input);
            self::fail('Expected response to be rejected.');
        } catch (OperationException $error) {
            self::assertSame($mode === 'error' ? 'fixture_error' : 'invalid_response', $error->errorCode);
            self::assertSame($debug ? 'pdf_extract_tables_debug' : 'pdf_deskew', $error->operation, 'Operation diagnostic');
            self::assertSame('fixture diagnostic', $error->stderr, 'Stderr diagnostic');
            self::assertNotSame('', $error->stdout, 'Stdout diagnostic');
            self::assertSame($mode === 'error' ? 7 : ($mode === 'exitstatus' ? 3 : 0), $error->exitCode, 'Exit diagnostic');
            self::assertSame([], glob($this->root.'/work/*'), 'Failure removes workspace');
        }
    }

    public static function invalidResponses(): iterable
    {
        foreach (['error', 'malformed', 'version', 'floatversion', 'status', 'arrayartifacts', 'datashape', 'boolshape', 'nullbool', 'relative', 'outside', 'missing', 'noise', 'exitstatus', 'missingdebugdata', 'missingdebugbool', 'missingdebugreport', 'missingdebugpdf', 'missingdebugjson', 'inconsistentdebug'] as $mode) {
            yield $mode => [$mode];
        }
    }
}
