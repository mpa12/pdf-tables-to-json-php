<?php

declare(strict_types=1);

namespace Mpa12\PdfTablesToJson\Tests\Integration;

use InvalidArgumentException;
use Mpa12\PdfTablesToJson\Tests\Support\FilesystemTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class PdfTablesToJsonOperationsTest extends FilesystemTestCase
{
    #[DataProvider('operations')]
    public function test_forwards_operation_and_options(string $method, string $binary, array $arguments, array $options, bool $hasData): void
    {
        [$client, $input] = $this->fixture();
        $result = $client->$method($input, ...$arguments);
        $workspace = $result->workspaceDirectory();
        $invocation = $this->readJson($workspace.'/invocation.json');
        self::assertSame($binary, $invocation['operation'], 'Executable actually invoked');
        self::assertSame(['--request-json', $workspace.'/request.json'], $invocation['arguments'], 'Argument vector');
        self::assertSame(['protocolVersion' => 1, 'input' => $input, 'workspace' => $workspace, 'options' => $options], $invocation['request'], 'Complete request');
        self::assertSame($hasData ? [['operation' => $binary, 'options' => $options]] : [], $result->data(), 'Exact returned data');
        self::assertSame(in_array($method, ['filterTablePages', 'extractTablesDebug'], true) ? true : null, $result->hasTables(), 'Table flag');
        if ($method === 'extractTablesDebug') {
            self::assertSame(['report', 'pdf', 'json'], array_keys($result->artifacts()), 'Exact debug keys');
        }
    }

    public static function operations(): array
    {
        return [
            'process defaults' => ['extractTables', 'pdf_extract_tables', [], ['workers' => 2], true],
            'debug defaults' => ['extractTablesDebug', 'pdf_extract_tables_debug', [], ['textMode' => 'auto'], true],
            'debug native' => ['extractTablesDebug', 'pdf_extract_tables_debug', ['native'], ['textMode' => 'native'], true],
            'contrast defaults' => ['enhanceContrast', 'pdf_enhance_contrast', [], ['threshold' => 180], false],
            'denoise defaults' => ['denoise', 'pdf_denoise', [], ['maxArea' => 4, 'threshold' => 245], false],
            'rotate defaults' => ['deskew', 'pdf_deskew', [], [], false],
            'red lines defaults' => ['highlightLines', 'pdf_highlight_lines', [], [], false],
            'detect defaults' => ['filterTablePages', 'pdf_filter_table_pages', [], [], false],
            'text layer defaults' => ['addTextLayer', 'pdf_add_text_layer', [], ['languages' => 'rus+eng'], false],
            'export defaults' => ['extractTablesFromTextLayer', 'pdf_extract_tables_from_text_layer', [], [], true],
            'custom workers' => ['extractTables', 'pdf_extract_tables', [7], ['workers' => 7], true],
            'custom contrast' => ['enhanceContrast', 'pdf_enhance_contrast', [null, 93], ['threshold' => 93], false],
            'custom denoise' => ['denoise', 'pdf_denoise', [null, 17, 211], ['maxArea' => 17, 'threshold' => 211], false],
            'custom languages' => ['addTextLayer', 'pdf_add_text_layer', [null, 'eng+deu'], ['languages' => 'eng+deu'], false],
        ];
    }

    #[DataProvider('outputOperations')]
    public function test_uses_supplied_output(string $method): void
    {
        [$client, $input] = $this->fixture();
        $output = $this->root.'/supplied output.pdf';
        $result = $client->$method($input, $output);
        self::assertSame($output, $this->readJson($result->workspaceDirectory().'/invocation.json')['request']['output'], 'Supplied output forwarded');
        self::assertSame($output, $result->outputPath(), 'Output getter');
        self::assertFileExists($output);
    }

    public static function outputOperations(): iterable
    {
        foreach (['enhanceContrast', 'denoise', 'deskew', 'highlightLines', 'filterTablePages', 'addTextLayer', 'extractTablesFromTextLayer'] as $method) {
            yield $method => [$method];
        }
    }

    #[DataProvider('invalidOptions')]
    public function test_rejects_invalid_options_before_execution(string $method, array $arguments): void
    {
        [$client, $input] = $this->fixture();
        try {
            $client->$method($input, ...$arguments);
            self::fail('Expected invalid options to be rejected.');
        } catch (InvalidArgumentException $error) {
            self::assertSame([], glob($this->root.'/work/*'), 'Validation before execution');
        }
    }

    public static function invalidOptions(): array
    {
        return [
            'workers low' => ['extractTables', [0]], 'workers high' => ['extractTables', [33]],
            'debug mode' => ['extractTablesDebug', ['ocr']],
            'contrast threshold' => ['enhanceContrast', [null, 256]],
            'denoise area low' => ['denoise', [null, 0]], 'denoise area high' => ['denoise', [null, 1001]],
            'denoise threshold' => ['denoise', [null, 4, 0]],
            'languages' => ['addTextLayer', [null, 'eng;cmd']],
        ];
    }
}
