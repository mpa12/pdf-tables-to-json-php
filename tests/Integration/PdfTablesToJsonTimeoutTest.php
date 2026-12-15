<?php

declare(strict_types=1);

namespace Mpa12\PdfTablesToJson\Tests\Integration;

use Mpa12\PdfTablesToJson\Exception\OperationException;
use Mpa12\PdfTablesToJson\PdfTablesToJson;
use Mpa12\PdfTablesToJson\Tests\Support\FilesystemTestCase;
use PHPUnit\Framework\Attributes\CoversNothing;

#[CoversNothing]
final class PdfTablesToJsonTimeoutTest extends FilesystemTestCase
{
    public function test_timeout_cleans_workspace(): void
    {
        [, $input] = $this->fixture('timeout');
        $client = new PdfTablesToJson($this->root.'/bin', $this->root.'/work', 0.2);

        try {
            $client->rotatePdf($input);
            $this->fail('Expected the operation to time out.');
        } catch (OperationException $exception) {
            $this->assertSame('timeout', $exception->errorCode);
        }

        $this->assertSame([], glob($this->root.'/work/*'));
    }

    public function test_timeout_terminates_ready_descendant_and_cleans_workspace(): void
    {
        if (PHP_OS_FAMILY !== 'Linux' || ! function_exists('posix_kill') || ! is_executable('/bin/setsid') || ! is_readable('/proc/self/stat')) {
            $this->markTestSkipped('Requires Linux /proc, posix_kill and /bin/setsid.');
        }
        [, $input] = $this->fixture('descendant');
        $pid = null;

        try {
            $client = new PdfTablesToJson($this->root.'/bin', $this->root.'/work', 2);
            try {
                $client->rotatePdf($input);
                $this->fail('Expected the operation with a descendant to time out.');
            } catch (OperationException $exception) {
                $this->assertSame('timeout', $exception->errorCode);
            }

            $this->assertFileExists($input.'.ready', 'Worker must signal readiness before timeout.');
            $pid = (int) file_get_contents($input.'.ready');
            $this->assertGreaterThan(1, $pid, 'Valid worker PID.');
            $deadline = microtime(true) + 2;
            do {
                $stat = @file_get_contents('/proc/'.$pid.'/stat');
                // A zombie has terminated, but may await reaping by the container init.
                $terminated = $stat === false || preg_match('/\) [ZX] /', $stat) === 1;
                if ($terminated) {
                    break;
                }
                usleep(20000);
            } while (microtime(true) < $deadline);

            $this->assertTrue($terminated, 'Ready descendant must be terminated, not merely silent.');
            $this->assertSame([], glob($this->root.'/work/*'));
        } finally {
            // Also clean up on a regression, without turning a failed assertion into a pass.
            if ($pid === null && is_file($input.'.ready')) {
                $pid = (int) file_get_contents($input.'.ready');
            }
            if ($pid !== null && $pid > 1) {
                @posix_kill($pid, 9);
            }
        }
    }
}
