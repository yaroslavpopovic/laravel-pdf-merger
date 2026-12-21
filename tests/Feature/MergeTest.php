<?php

declare(strict_types=1);

use Softplaceweb\PdfMerger\Facades\PdfMerger;
use Softplaceweb\PdfMerger\Guesser\RegexGuesser;

it('merges two PDFs as the billing documents do', function (): void {
    $merged = PdfMerger::init()
        ->addPDF(testPdf(4))
        ->addPDF(testPdf(5))
        ->merge()
        ->save('merged.pdf', 'string');

    expect($merged)->toBeString()->toStartWith('%PDF-1.4')
        ->and(orientations($merged))->toHaveCount(2);
});

it('converts the PDFs above 1.4 with Ghostscript, overwriting them, before merging', function (): void {
    $merger = PdfMerger::init();

    foreach ([4, 5, 6, 7, 8] as $version)
    {
        $merger->addPDF(testPdf($version));
    }

    $merged = $merger->merge()->save('merged.pdf', 'string');

    expect(orientations($merged))->toHaveCount(5)
        ->and(array_map(fn (int $version): string => (new RegexGuesser)->guess(testPdf($version)), [4, 5, 6, 7, 8]))
        ->toBe(['1.3', '1.4', '1.4', '1.4', '1.4']);
});

it('saves the merged PDF to a file', function (): void {
    $path = $this->dir().'/merged.pdf';

    expect(PdfMerger::init()->addPDF(testPdf(4))->merge()->save($path))->toBeTrue()
        ->and(orientations((string) file_get_contents($path)))->toBe(['P']);
});

it('sends the merged PDF to the browser', function (string $mode): void {
    ob_start();
    $result = PdfMerger::init()->addPDF(testPdf(4))->merge()->save('merged.pdf', $mode);
    $output = (string) ob_get_clean();

    expect($result)->toBeTrue()->and($output)->toStartWith('%PDF-');
})->with(['download', 'inline']);

it('keeps the chosen pages, in the given order', function (): void {
    $pdf = pdfWithPages('pages.pdf', 'P', 'L', 'P', 'L');

    $merged = PdfMerger::init()
        ->addPDF($pdf, '2, 4-4,1-3')
        ->merge()
        ->save('merged.pdf', 'string');

    expect(orientations($merged))->toBe(['L', 'L', 'P', 'L', 'P']);
});

it('takes a list of files with pages and orientation', function (): void {
    $pdf = pdfWithPages('pages.pdf', 'P', 'L');

    $merged = PdfMerger::init()
        ->addPDF([
            ['filePath' => $pdf, 'pages' => '2'],
            ['filePath' => testPdf(4), 'orientation' => 'L'],
            ['filePath' => testPdf(5)],
        ])
        ->merge()
        ->save('merged.pdf', 'string');

    expect(orientations($merged))->toBe(['L', 'L', 'P']);
});

it('takes a page as a number, as the README shows', function (): void {
    $pdf = pdfWithPages('pages.pdf', 'P', 'L');

    $merged = PdfMerger::init()
        ->addPDF($pdf, 2)
        ->addPDF([['filePath' => $pdf, 'pages' => 1]])
        ->merge()
        ->save('merged.pdf', 'string');

    expect(orientations($merged))->toBe(['L', 'P']);
});

it('applies the orientation of the merge to the files without one', function (): void {
    $merged = PdfMerger::init()
        ->addPDF(testPdf(4))
        ->addPDF(testPdf(5), orientation: 'P')
        ->merge('L')
        ->save('merged.pdf', 'string');

    expect(orientations($merged))->toBe(['L', 'P']);
});

it('adds a blank page after the documents with an odd number of pages', function (): void {
    $pdf = pdfWithPages('pages.pdf', 'P', 'P');

    $merged = PdfMerger::init()
        ->addPDF(testPdf(4))
        ->addPDF($pdf)
        ->addPDF(testPdf(5))
        ->duplexMerge()
        ->save('merged.pdf', 'string');

    expect(orientations($merged))->toHaveCount(6);
});

it('writes only the known metadata', function (): void {
    $merged = PdfMerger::init()
        ->addPDF(testPdf(4))
        ->merge(meta: ['title' => 'Fattura è', 'author' => '2P2', 'sourceFile' => '/etc/passwd', 'Output' => 'x'])
        ->save('merged.pdf', 'string');

    expect($merged)->toContain('/Title (')->toContain('/Author (')->not->toContain('passwd');
});

it('starts empty after init', function (): void {
    PdfMerger::init()->addPDF(testPdf(4));

    expect(fn (): mixed => PdfMerger::init()->merge())->toThrow(RuntimeException::class, 'No PDFs to merge.');
});

it('refuses a file that does not exist', function (): void {
    PdfMerger::init()->addPDF($this->dir().'/missing.pdf');
})->throws(RuntimeException::class, 'Could not locate PDF on');

it('refuses a directory', function (): void {
    PdfMerger::init()->addPDF($this->dir());
})->throws(RuntimeException::class, 'Could not locate PDF on');

it('refuses pages that are not a list of pages', function (string $pages): void {
    PdfMerger::init()->addPDF(testPdf(4), $pages);
})->with(['', 'a', '1-', '1,,2', '1-2-3', '-1'])->throws(RuntimeException::class, 'Invalid pages');

it('refuses a range that goes backwards', function (): void {
    PdfMerger::init()->addPDF(testPdf(4), '3-1');
})->throws(RuntimeException::class, "Starting page, '3' is greater than ending page '1'.");

it('refuses pages that are not in the file, before reading them', function (string $pages, int $page): void {
    expect(fn (): mixed => PdfMerger::init()->addPDF(testPdf(4), $pages)->merge())
        ->toThrow(RuntimeException::class, sprintf("Could not load page '%d'", $page));
})->with([
    'beyond the end' => ['1-999999999', 999999999],
    'page zero' => ['0', 0],
]);

it('uses the Ghostscript command that has been set', function (): void {
    $merger = PdfMerger::init();
    $merger->setGhostscript('false');

    $merger->addPDF(testPdf(6))->merge();
})->throws(RuntimeException::class);
