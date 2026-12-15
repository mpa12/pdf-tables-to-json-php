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
        self::assertSame(in_array($method, ['detectTablesPdf', 'processPdfDebug'], true) ? true : null, $result->hasTables(), 'Table flag');
        if ($method === 'processPdfDebug') {
            self::assertSame(['contrast', 'denoise', 'rotated', 'detected', 'textLayer', 'json'], array_keys($result->artifacts()), 'Exact debug keys');
        }
    }

    public static function operations(): array
    {
        return [
            'process defaults' => ['processPdf', 'process_pdf', [], ['workers' => 2], true],
            'debug defaults' => ['processPdfDebug', 'process_pdf_debug', [], [], false],
            'contrast defaults' => ['contrastPdf', 'contrast_pdf', [], ['threshold' => 180], false],
            'denoise defaults' => ['denoisePdf', 'denoise_pdf', [], ['maxArea' => 4, 'threshold' => 245], false],
            'rotate defaults' => ['rotatePdf', 'rotate_pdf', [], [], false],
            'red lines defaults' => ['redLinesPdf', 'red_lines_pdf', [], [], false],
            'detect defaults' => ['detectTablesPdf', 'detect_tables_pdf', [], [], false],
            'text layer defaults' => ['textLayerPdf', 'text_layer_pdf', [], ['languages' => 'rus+eng'], false],
            'export defaults' => ['tablesToJson', 'tables_to_json', [], [], true],
            'custom workers' => ['processPdf', 'process_pdf', [7], ['workers' => 7], true],
            'custom contrast' => ['contrastPdf', 'contrast_pdf', [null, 93], ['threshold' => 93], false],
            'custom denoise' => ['denoisePdf', 'denoise_pdf', [null, 17, 211], ['maxArea' => 17, 'threshold' => 211], false],
            'custom languages' => ['textLayerPdf', 'text_layer_pdf', [null, 'eng+deu'], ['languages' => 'eng+deu'], false],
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
        foreach (['contrastPdf', 'denoisePdf', 'rotatePdf', 'redLinesPdf', 'detectTablesPdf', 'textLayerPdf', 'tablesToJson'] as $method) {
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
            'workers low' => ['processPdf', [0]], 'workers high' => ['processPdf', [33]],
            'contrast threshold' => ['contrastPdf', [null, 256]],
            'denoise area low' => ['denoisePdf', [null, 0]], 'denoise area high' => ['denoisePdf', [null, 1001]],
            'denoise threshold' => ['denoisePdf', [null, 4, 0]],
            'languages' => ['textLayerPdf', [null, 'eng;cmd']],
        ];
    }
}
