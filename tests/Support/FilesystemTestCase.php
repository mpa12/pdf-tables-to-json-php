<?php

declare(strict_types=1);

namespace Mpa12\PdfTablesToJson\Tests\Support;

use Mpa12\PdfTablesToJson\PdfTablesToJson;
use Mpa12\PdfTablesToJson\Workspace;
use PHPUnit\Framework\TestCase;

abstract class FilesystemTestCase extends TestCase
{
    protected string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir().'/pdf-tools tests '.bin2hex(random_bytes(8));
        self::assertTrue(mkdir($this->root, 0700), 'Create test directory');
    }

    protected function tearDown(): void
    {
        try {
            Workspace::remove($this->root);
        } finally {
            parent::tearDown();
        }
    }

    protected function fixture(string $mode = 'ok'): array
    {
        mkdir($this->root.'/bin', 0700);
        mkdir($this->root.'/work', 0700);
        foreach (['process_pdf', 'process_pdf_debug', 'contrast_pdf', 'denoise_pdf', 'rotate_pdf',
            'red_lines_pdf', 'detect_tables_pdf', 'text_layer_pdf', 'tables_to_json'] as $binary) {
            self::assertTrue(copy(__DIR__.'/../fixtures/native.php', $this->root.'/bin/'.$binary), 'Copy fixture');
            self::assertTrue(chmod($this->root.'/bin/'.$binary, 0700), 'Make fixture executable');
        }
        $input = $this->root.'/input ; $(no-shell).pdf';
        file_put_contents($input, $mode);

        return [new PdfTablesToJson($this->root.'/bin', $this->root.'/work'), $input];
    }

    protected function readJson(string $path): array
    {
        return json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    protected function linkOrSkip(string $target, string $link): void
    {
        if (! function_exists('symlink') || ! @symlink($target, $link)) {
            self::markTestSkipped('Filesystem symlinks are unavailable.');
        }
    }
}
