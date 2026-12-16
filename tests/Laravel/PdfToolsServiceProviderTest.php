<?php

declare(strict_types=1);

namespace Mpa12\PdfTablesToJson\Tests\Laravel;

use Illuminate\Config\Repository;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Mpa12\PdfTablesToJson\Laravel\PdfTablesToJson as PdfFacade;
use Mpa12\PdfTablesToJson\Laravel\PdfToolsServiceProvider;
use Mpa12\PdfTablesToJson\PdfTablesToJson;
use Mpa12\PdfTablesToJson\Tests\Support\FilesystemTestCase;
use PHPUnit\Framework\Attributes\CoversNothing;

#[CoversNothing]
final class PdfToolsServiceProviderTest extends FilesystemTestCase
{
    public function test_configured_singleton_and_facade(): void
    {
        if (! class_exists(Application::class)) {
            $this->markTestSkipped('Set PDF_TOOLS_AUTOLOAD to an autoloader containing Laravel to run this optional integration test.');
        }
        [, $input] = $this->fixture();
        $previousApp = Application::getInstance();
        $previousFacadeApp = Facade::getFacadeApplication();

        try {
            $app = new Application($this->root);
            $config = [
                'binary_directory' => $this->root.'/bin',
                'workspace_directory' => $this->root.'/work',
                'timeout' => 10,
            ];
            $app->instance('config', new Repository(['pdf-tools' => $config]));
            Facade::clearResolvedInstances();
            Facade::setFacadeApplication($app);
            $provider = new PdfToolsServiceProvider($app);
            $provider->register();
            $provider->boot();

            $this->assertSame($config, $app['config']->get('pdf-tools'));
            $this->assertSame($app->make(PdfTablesToJson::class), $app->make(PdfTablesToJson::class));

            $result = PdfFacade::extractTables($input, workers: 5);

            $this->assertSame([['operation' => 'pdf_extract_tables', 'options' => ['workers' => 5]]], $result->data());
            $this->assertSame($this->root.'/work', dirname($result->workspaceDirectory()));
            $workspace = $result->workspaceDirectory();
            $result->cleanup();
            $this->assertDirectoryDoesNotExist($workspace);
        } finally {
            Facade::clearResolvedInstances();
            Facade::setFacadeApplication($previousFacadeApp);
            Application::setInstance($previousApp);
        }
    }
}
