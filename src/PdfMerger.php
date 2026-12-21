<?php

declare(strict_types=1);

namespace Softplaceweb\PdfMerger;

use RuntimeException;
use setasign\Fpdi\Fpdi;
use Softplaceweb\PdfMerger\Converter\GhostscriptConverter;
use Softplaceweb\PdfMerger\Converter\GhostscriptConverterCommand;
use Softplaceweb\PdfMerger\Guesser\RegexGuesser;

/**
 * Unisce più PDF in uno con FPDI su FPDF. I PDF oltre la versione 1.4 si convertono prima a 1.4 con Ghostscript,
 * sovrascrivendo il file, perché il parser gratuito di FPDI non legge gli xref compressi.
 */
final class PdfMerger
{
    /**
     * Le chiavi di $meta accettate da merge(), con il metodo di FPDF che le scrive.
     */
    private const META = [
        'title' => 'SetTitle',
        'author' => 'SetAuthor',
        'subject' => 'SetSubject',
        'keywords' => 'SetKeywords',
        'creator' => 'SetCreator',
    ];

    /**
     * I file da unire: percorso, intervalli di pagine (null: tutte) e orientamento.
     *
     * @var list<array{path: string, ranges: list<array{int, int}>|null, orientation: string|null}>
     */
    private array $files = [];

    private Fpdi $pdf;

    private string $ghostscript = 'gs -sDEVICE=pdfwrite -dCompatibilityLevel=%s -dPDFSETTINGS=/default -dNOPAUSE -dQUIET -dBATCH';

    public function __construct()
    {
        $this->init();
    }

    public function init(): static
    {
        $this->files = [];
        $this->pdf = new Fpdi;

        return $this;
    }

    /**
     * Il comando di Ghostscript, con %s al posto della versione. Si divide negli spazi e non passa dalla shell.
     */
    public function setGhostscript(string $ghostscript): void
    {
        $this->ghostscript = $ghostscript;
    }

    /**
     * Aggiunge un PDF da unire. Le pagine si scrivono come «1,3,6, 12-16», come un numero, oppure «all».
     *
     * @param  string|list<array{filePath: string, pages?: int|string, orientation?: string|null}>  $filePath
     */
    public function addPDF(string|array $filePath, int|string $pages = 'all', ?string $orientation = null): self
    {
        if (is_array($filePath))
        {
            foreach ($filePath as $file)
            {
                $this->addPDF($file['filePath'], $file['pages'] ?? 'all', $file['orientation'] ?? null);
            }

            return $this;
        }

        $pages = (string) $pages;
        $path = realpath($filePath);

        throw_if($path === false || !is_file($path), RuntimeException::class, 'Could not locate PDF on '.$filePath);

        $this->files[] = [
            'path' => $path,
            'ranges' => mb_strtolower($pages) === 'all' ? null : $this->parsePages($pages),
            'orientation' => $orientation,
        ];

        return $this;
    }

    /**
     * Unisce i PDF aggiunti.
     *
     * @param  array<string, string>  $meta  title, author, subject, keywords, creator
     *
     * @throws RuntimeException se non ci sono PDF da unire
     */
    public function merge(?string $orientation = null, array $meta = []): self
    {
        $this->doMerge($orientation, $meta, duplex: false);

        return $this;
    }

    /**
     * Unisce i PDF aggiunti, con una pagina bianca dopo ogni documento di pagine dispari, per la stampa fronte-retro.
     *
     * @param  array<string, string>  $meta  title, author, subject, keywords, creator
     *
     * @throws RuntimeException se non ci sono PDF da unire
     */
    public function duplexMerge(?string $orientation = null, array $meta = []): self
    {
        $this->doMerge($orientation, $meta, duplex: true);

        return $this;
    }

    /**
     * Scrive il PDF unito: «file» (predefinito), «download», «string» (lo restituisce), altro: inline nel browser.
     */
    public function save(string $outputPath = 'newfile.pdf', string $outputMode = 'file'): string|true
    {
        $destination = match (mb_strtolower($outputMode))
        {
            'download' => 'D',
            'file' => 'F',
            'string' => 'S',
            default => 'I',
        };

        /** @var string $output FPDF restituisce il PDF con «S», altrimenti una stringa vuota. */
        $output = $this->pdf->Output($destination, $outputPath, true);

        return $destination === 'S' ? $output : true;
    }

    /**
     * @param  array<string, string>  $meta
     */
    private function doMerge(?string $orientation, array $meta, bool $duplex): void
    {
        throw_if($this->files === [], RuntimeException::class, 'No PDFs to merge.');

        foreach (array_intersect_key(self::META, $meta) as $key => $method)
        {
            $this->pdf->{$method}($meta[$key], true);
        }

        foreach ($this->files as $file)
        {
            $this->makeCompatible($file['path']);

            $count = $this->pdf->setSourceFile($file['path']);
            $fileOrientation = $file['orientation'] ?? $orientation;
            $size = ['width' => 0.0, 'height' => 0.0];
            $pageOrientation = $fileOrientation ?? 'P';

            foreach ($this->pages($file['ranges'] ?? [[1, $count]], $count, $file['path']) as $page)
            {
                $template = $this->pdf->importPage($page);
                /** @var array{width: float, height: float} $size */
                $size = $this->pdf->getTemplateSize($template);
                $pageOrientation = $fileOrientation ?? ($size['width'] < $size['height'] ? 'P' : 'L');

                $this->pdf->AddPage($pageOrientation, [$size['width'], $size['height']]);
                $this->pdf->useTemplate($template);
            }

            /** @var int $pages */
            $pages = $this->pdf->PageNo();

            if ($duplex && $pages % 2 === 1)
            {
                $this->pdf->AddPage($pageOrientation, [$size['width'], $size['height']]);
            }
        }
    }

    /**
     * Le pagine degli intervalli, dopo aver controllato che esistano tutte nel file.
     *
     * @param  list<array{int, int}>  $ranges
     * @return iterable<int>
     */
    private function pages(array $ranges, int $count, string $path): iterable
    {
        foreach ($ranges as [$start, $end])
        {
            if ($start < 1 || $end > $count)
            {
                throw new RuntimeException(sprintf("Could not load page '%d' in PDF '%s'. Check that the page exists.", $start < 1 ? $start : $end, $path));
            }
        }

        foreach ($ranges as [$start, $end])
        {
            yield from range($start, $end);
        }
    }

    /**
     * «1,3,4, 16-50» in intervalli [inizio, fine].
     *
     * @return list<array{int, int}>
     */
    private function parsePages(string $pages): array
    {
        $pages = (string) preg_replace('/\s+/', '', $pages);

        if (preg_match('/^\d+(-\d+)?(,\d+(-\d+)?)*$/', $pages) !== 1)
        {
            throw new RuntimeException(sprintf("Invalid pages '%s': use a list like '1,3,6,12-16'.", $pages));
        }

        $ranges = [];

        foreach (explode(',', $pages) as $part)
        {
            $bounds = explode('-', $part);
            $start = (int) $bounds[0];
            $end = (int) ($bounds[1] ?? $bounds[0]);

            if ($start > $end)
            {
                throw new RuntimeException(sprintf("Starting page, '%d' is greater than ending page '%d'.", $start, $end));
            }

            $ranges[] = [$start, $end];
        }

        return $ranges;
    }

    private function makeCompatible(string $path): void
    {
        if (in_array((new RegexGuesser)->guess($path), ['1.3', '1.4'], true))
        {
            return;
        }

        (new GhostscriptConverter(new GhostscriptConverterCommand($this->ghostscript)))->convert($path, '1.4');
    }
}
