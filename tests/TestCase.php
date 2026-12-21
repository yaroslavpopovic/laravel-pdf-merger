<?php

declare(strict_types=1);

namespace Softplaceweb\PdfMerger\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Override;
use Softplaceweb\PdfMerger\PdfMergerServiceProvider;
use Symfony\Component\Filesystem\Filesystem;

abstract class TestCase extends Orchestra
{
    /**
     * La cartella del test, con le copie dei PDF di prova: la conversione sovrascrive i file.
     */
    private string $dir;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = sys_get_temp_dir().'/pdf-merger-'.bin2hex(random_bytes(8));
        (new Filesystem)->mirror(__DIR__.'/test_files', $this->dir);
    }

    #[Override]
    protected function tearDown(): void
    {
        (new Filesystem)->remove($this->dir);

        parent::tearDown();
    }

    final public function dir(): string
    {
        return $this->dir;
    }

    /**
     * @return list<class-string>
     */
    #[Override]
    protected function getPackageProviders($app): array
    {
        return [PdfMergerServiceProvider::class];
    }
}
