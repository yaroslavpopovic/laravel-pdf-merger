<?php

declare(strict_types=1);

/*
 * This file is part of the PDF Version Converter.
 *
 * (c) Thiago Rodrigues <xthiago@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Softplaceweb\PdfMerger\Converter;

use RuntimeException;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Converte la versione di un PDF con Ghostscript, sovrascrivendo il file. Il file intermedio nasce con
 * tempnam (nome casuale, permessi 0600) e si cancella sempre, anche se la conversione fallisce.
 *
 * @author Thiago Rodrigues <xthiago@gmail.com>
 */
final readonly class GhostscriptConverter implements ConverterInterface
{
    private string $tmp;

    public function __construct(
        private GhostscriptConverterCommand $command,
        private Filesystem $fs = new Filesystem,
        ?string $tmp = null,
    ) {
        $this->tmp = $tmp ?? sys_get_temp_dir();
    }

    public function convert(string $file, string $newVersion): void
    {
        $tmpFile = $this->fs->tempnam($this->tmp, 'pdf_version_changer_', '.pdf');

        try
        {
            $this->command->run($file, $tmpFile, $newVersion);

            if (filesize($tmpFile) === 0)
            {
                throw new RuntimeException(sprintf("The generated file '%s' is empty.", $tmpFile));
            }

            $this->fs->copy($tmpFile, $file, true);
        }
        finally
        {
            $this->fs->remove($tmpFile);
        }
    }
}
