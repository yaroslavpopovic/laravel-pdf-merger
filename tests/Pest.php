<?php

declare(strict_types=1);

use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;
use Softplaceweb\PdfMerger\Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature');

/**
 * La cartella del test in corso.
 */
function testDir(): string
{
    /** @var TestCase $test */
    $test = test();

    return $test->dir();
}

/**
 * La copia di un PDF di prova nella cartella del test: «4» è la versione 1.3, «8» la 1.7.
 */
function testPdf(int $version): string
{
    return testDir().'/testPDF_Original_Version.'.$version.'.x.pdf';
}

/**
 * Un PDF di prova con una pagina per ogni formato: «P» A4 verticale, «L» A4 orizzontale.
 */
function pdfWithPages(string $name, string ...$orientations): string
{
    $path = testDir().'/'.$name;
    $pdf = new Fpdi;
    $pdf->SetFont('Helvetica');

    foreach ($orientations as $orientation)
    {
        $pdf->AddPage($orientation);
        $pdf->Cell(0, 10, 'Page '.$pdf->PageNo());
    }

    $pdf->Output('F', $path);

    return $path;
}

/**
 * Il formato delle pagine di un PDF: «P» o «L» per ognuna.
 *
 * @return list<string>
 */
function orientations(string $pdf): array
{
    $reader = new Fpdi;
    $count = $reader->setSourceFile(StreamReader::createByString($pdf));

    return array_map(function (int $page) use ($reader): string {
        /** @var array{width: float, height: float} $size */
        $size = $reader->getTemplateSize($reader->importPage($page));

        return $size['width'] < $size['height'] ? 'P' : 'L';
    }, range(1, $count));
}
