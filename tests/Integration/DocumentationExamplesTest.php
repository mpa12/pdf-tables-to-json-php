<?php

declare(strict_types=1);

namespace Mpa12\PdfTablesToJson\Tests\Integration;

use Mpa12\PdfTablesToJson\Tests\Support\FilesystemTestCase;
use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Component\Process\Process;

#[CoversNothing]
final class DocumentationExamplesTest extends FilesystemTestCase
{
    public function test_extract_prints_only_table_data(): void
    {
        [, $input] = $this->fixture('example');
        $process = $this->runExample('extract', $input);

        self::assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        self::assertJsonStringEqualsJsonString('[{"page":1,"table":[["Code","Units"],["0012","8"]]}]', $process->getOutput());
    }

    public function test_redirected_debug_prints_the_report_without_a_prompt(): void
    {
        [, $input] = $this->fixture('example');
        $process = $this->runExample('debug', $input);

        self::assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        self::assertJsonStringEqualsJsonString('{"retainedPages":1}', $process->getOutput());
        self::assertSame('', $process->getErrorOutput());
    }

    public function test_csv_preserves_identifiers_and_includes_page_and_table_numbers(): void
    {
        [, $input] = $this->fixture('example');
        $process = $this->runExample('export-csv', $input);

        self::assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        self::assertSame("1,1,Code,Units\n1,1,0012,8\n", $process->getOutput());
    }

    public function test_batch_reports_failures_separately_and_keeps_successes(): void
    {
        [, $input] = $this->fixture('example');
        file_put_contents($this->root.'/bad.PDF', 'error');
        file_put_contents($this->root.'/ignored.txt', 'error');
        $process = $this->runExample('batch-processing', $this->root);

        self::assertSame(1, $process->getExitCode());
        self::assertJsonStringEqualsJsonString('{"file":"bad.PDF","error":"fixture_error"}', $process->getErrorOutput());
        $record = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(basename($input), $record['file']);
        self::assertSame(['0012', '8'], $record['tables'][0]['table'][1]);
    }

    private function runExample(string $script, string $input): Process
    {
        $process = new Process([PHP_BINARY, __DIR__."/../../docs/examples/{$script}.php", $input], $this->root, [
            'PDF_TOOLS_BINARY_DIRECTORY' => $this->root.'/bin',
            'PDF_TOOLS_WORKSPACE_DIRECTORY' => $this->root.'/work',
        ]);
        $process->run();
        self::assertSame(['.', '..'], scandir($this->root.'/work'));

        return $process;
    }
}
