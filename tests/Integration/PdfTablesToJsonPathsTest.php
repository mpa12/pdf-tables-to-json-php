<?php

declare(strict_types=1);

namespace Mpa12\PdfTablesToJson\Tests\Integration;

use Mpa12\PdfTablesToJson\Exception\OperationException;
use Mpa12\PdfTablesToJson\Tests\Support\FilesystemTestCase;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversNothing]
final class PdfTablesToJsonPathsTest extends FilesystemTestCase
{
    #[DataProvider('unsafeOutputPaths')]
    public function test_rejects_unsafe_output_without_changing_input_or_creating_workspace(string $kind): void
    {
        [$client, $input] = $this->fixture();
        $output = match ($kind) {
            'same input' => $input,
            'workspace' => $this->root.'/work/output.pdf',
            'symlink' => $this->root.'/output-link.pdf',
        };
        if ($kind === 'symlink') {
            $this->linkOrSkip($input, $output);
        }

        try {
            $client->rotatePdf($input, $output);
            $this->fail('Expected unsafe output to be rejected.');
        } catch (OperationException $exception) {
            $this->assertSame('invalid_argument', $exception->errorCode);
        }

        $this->assertSame('ok', file_get_contents($input));
        $this->assertSame([], glob($this->root.'/work/*'));
        if ($kind === 'symlink') {
            $this->assertTrue(is_link($output), 'Output link must remain untouched.');
        }
    }

    public static function unsafeOutputPaths(): array
    {
        return [
            'same input' => ['same input'],
            'workspace' => ['workspace'],
            'symlink' => ['symlink'],
        ];
    }

    public function test_rejects_executable_symlink_escape_without_leaking_workspace(): void
    {
        [$client, $input] = $this->fixture();
        unlink($this->root.'/bin/rotate_pdf');
        $this->linkOrSkip(PHP_BINARY, $this->root.'/bin/rotate_pdf');

        try {
            $client->rotatePdf($input);
            $this->fail('Expected executable symlink escape to be rejected.');
        } catch (OperationException $exception) {
            $this->assertSame('execution_failed', $exception->errorCode);
        }

        $this->assertSame([], glob($this->root.'/work/*'));
    }

    public function test_failure_preserves_existing_output(): void
    {
        [$client, $input] = $this->fixture('error');
        $output = $this->root.'/preserved.pdf';
        file_put_contents($output, 'preserve me');

        try {
            $client->rotatePdf($input, $output);
            $this->fail('Expected the fixture operation to fail.');
        } catch (OperationException $exception) {
            $this->assertSame('fixture_error', $exception->errorCode);
        }

        $this->assertSame('preserve me', file_get_contents($output));
    }
}
