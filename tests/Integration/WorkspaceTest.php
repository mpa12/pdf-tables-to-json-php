<?php

declare(strict_types=1);

namespace Mpa12\PdfTablesToJson\Tests\Integration;

use Mpa12\PdfTablesToJson\Tests\Support\FilesystemTestCase;
use Mpa12\PdfTablesToJson\Workspace;
use PHPUnit\Framework\Attributes\CoversNothing;

#[CoversNothing]
final class WorkspaceTest extends FilesystemTestCase
{
    public function test_removes_nested_files_and_links_without_following_targets(): void
    {
        mkdir($this->root.'/target');
        file_put_contents($this->root.'/target/keep', 'keep');
        mkdir($this->root.'/workspace');
        mkdir($this->root.'/workspace/nested');
        file_put_contents($this->root.'/workspace/nested/remove', 'remove');
        $this->linkOrSkip($this->root.'/target', $this->root.'/workspace/directory-link');
        $this->linkOrSkip($this->root.'/target/keep', $this->root.'/workspace/file-link');
        $this->linkOrSkip($this->root.'/missing', $this->root.'/workspace/dangling-link');

        Workspace::remove($this->root.'/workspace');

        $this->assertDirectoryDoesNotExist($this->root.'/workspace');
        $this->assertSame('keep', file_get_contents($this->root.'/target/keep'));
    }

    public function test_removes_top_level_link_without_following_target(): void
    {
        mkdir($this->root.'/target');
        file_put_contents($this->root.'/target/keep', 'keep');
        $this->linkOrSkip($this->root.'/target', $this->root.'/root-link');

        Workspace::remove($this->root.'/root-link');

        $this->assertFalse(is_link($this->root.'/root-link'));
        $this->assertSame('keep', file_get_contents($this->root.'/target/keep'));
    }
}
