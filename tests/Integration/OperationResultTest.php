<?php

declare(strict_types=1);

namespace Mpa12\PdfTablesToJson\Tests\Integration;

use Mpa12\PdfTablesToJson\Tests\Support\FilesystemTestCase;
use PHPUnit\Framework\Attributes\CoversNothing;
use stdClass;

#[CoversNothing]
final class OperationResultTest extends FilesystemTestCase
{
    public function test_serializes_data_and_empty_artifacts(): void
    {
        [$client, $input] = $this->fixture();
        $result = $client->processPdf($input);
        $expected = ['protocolVersion' => 1, 'status' => 'ok', 'data' => [['operation' => 'process_pdf', 'options' => ['workers' => 2]]], 'artifacts' => []];

        $this->assertSame($expected, $result->toArray());
        $this->assertSame($expected, json_decode($result->toJson(), true, 512, JSON_THROW_ON_ERROR));
        $this->assertInstanceOf(stdClass::class, json_decode($result->toJson())->artifacts);
        $this->assertSame($result->toJson(), json_encode($result, JSON_THROW_ON_ERROR));
    }

    public function test_serializes_artifacts_and_has_tables_without_adding_absent_data(): void
    {
        [$client, $input] = $this->fixture();
        $result = $client->detectTablesPdf($input);

        $this->assertSame(['protocolVersion' => 1, 'status' => 'ok', 'artifacts' => ['output' => $result->outputPath()], 'hasTables' => true], $result->toArray());
        $this->assertSame($result->toArray(), json_decode($result->toJson(), true, 512, JSON_THROW_ON_ERROR));
    }

    public function test_cleanup_is_idempotent_and_does_not_affect_other_private_workspaces(): void
    {
        [$client, $input] = $this->fixture();
        $first = $client->rotatePdf($input);
        $second = $client->rotatePdf($input);
        $workspace = $first->workspaceDirectory();

        $this->assertNotSame($workspace, $second->workspaceDirectory());
        $this->assertSame(0700, fileperms($workspace) & 0777);

        $first->cleanup();
        $first->cleanup();

        $this->assertFileDoesNotExist($workspace);
        $this->assertFileExists($second->outputPath());
    }

    public function test_workspace_survives_result_destruction(): void
    {
        [$client, $input] = $this->fixture();
        $result = $client->rotatePdf($input);
        $workspace = $result->workspaceDirectory();

        unset($result);
        gc_collect_cycles();

        $this->assertDirectoryExists($workspace);
    }

    public function test_cleanup_preserves_caller_supplied_output(): void
    {
        [$client, $input] = $this->fixture();
        $output = $this->root.'/external.pdf';
        $result = $client->rotatePdf($input, $output);

        $result->cleanup();

        $this->assertSame('%PDF fixture', file_get_contents($output));
    }
}
