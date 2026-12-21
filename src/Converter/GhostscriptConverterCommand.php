<?php

declare(strict_types=1);

namespace Softplaceweb\PdfMerger\Converter;

use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Il comando di Ghostscript. Gli argomenti passano a Process come array, mai dalla shell: i percorsi dei file
 * non vengono interpretati. Il comando si divide negli spazi (niente virgolette), %s è la versione del PDF.
 * -dSAFER impedisce a un PDF di leggere o scrivere altri file.
 *
 * This file is part of the PDF Version Converter.
 * (c) Thiago Rodrigues <xthiago@gmail.com>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * @author Thiago Rodrigues <xthiago@gmail.com>
 */
final readonly class GhostscriptConverterCommand
{
    private const DEFAULT = 'gs -sDEVICE=pdfwrite -dCompatibilityLevel=%s -dPDFSETTINGS=/screen -dNOPAUSE -dQUIET -dBATCH -dColorConversionStrategy=/LeaveColorUnchanged -dEncodeColorImages=false -dEncodeGrayImages=false -dEncodeMonoImages=false -dDownsampleMonoImages=false -dDownsampleGrayImages=false -dDownsampleColorImages=false -dAutoFilterColorImages=false -dAutoFilterGrayImages=false -dColorImageFilter=/FlateEncode -dGrayImageFilter=/FlateEncode';

    /**
     * @var list<string>
     */
    private array $arguments;

    public function __construct(?string $command = null)
    {
        $this->arguments = preg_split('/\s+/', $command ?? self::DEFAULT, flags: PREG_SPLIT_NO_EMPTY) ?: [];

        throw_if($this->arguments === [], RuntimeException::class, 'The Ghostscript command is empty.');
    }

    /**
     * Gli argomenti del comando, per convertire $originalFile in $newFile alla versione $newVersion.
     *
     * @return list<string>
     */
    public function arguments(string $originalFile, string $newFile, string $newVersion): array
    {
        $arguments = str_replace('%s', $newVersion, $this->arguments);

        if (!in_array('-dSAFER', $arguments, true))
        {
            array_splice($arguments, 1, 0, '-dSAFER');
        }

        return [...$arguments, '-o', $newFile, '-f', $originalFile];
    }

    public function run(string $originalFile, string $newFile, string $newVersion): void
    {
        $process = new Process($this->arguments($originalFile, $newFile, $newVersion));
        $process->run();

        if (!$process->isSuccessful())
        {
            throw new RuntimeException($process->getErrorOutput() ?: $process->getOutput());
        }
    }
}
