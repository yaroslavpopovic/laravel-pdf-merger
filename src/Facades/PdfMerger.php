<?php

declare(strict_types=1);

namespace Softplaceweb\PdfMerger\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Softplaceweb\PdfMerger\PdfMerger init()
 * @method static \Softplaceweb\PdfMerger\PdfMerger addPDF(string|array<int, array{filePath: string, pages?: int|string, orientation?: string|null}> $filePath, int|string $pages = 'all', ?string $orientation = null)
 * @method static \Softplaceweb\PdfMerger\PdfMerger merge(?string $orientation = null, array<string, string> $meta = [])
 * @method static \Softplaceweb\PdfMerger\PdfMerger duplexMerge(?string $orientation = null, array<string, string> $meta = [])
 * @method static string|true save(string $outputPath = 'newfile.pdf', string $outputMode = 'file')
 * @method static void setGhostscript(string $ghostscript)
 *
 * @see \Softplaceweb\PdfMerger\PdfMerger
 */
final class PdfMerger extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'PdfMerger';
    }
}
