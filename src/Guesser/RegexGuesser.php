<?php

declare(strict_types=1);

namespace Softplaceweb\PdfMerger\Guesser;

use RuntimeException;

/**
 * Legge i primi 1024 byte del PDF e ne cerca la versione nell'intestazione %PDF-x.y.
 *
 * This file is part of the PDF Version Converter.
 * (c) Thiago Rodrigues <xthiago@gmail.com>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * @author Thiago Rodrigues <xthiago@gmail.com>
 */
final class RegexGuesser implements GuesserInterface
{
    public function guess(string $file): string
    {
        $head = is_file($file) ? file_get_contents($file, length: 1024) : false;

        if ($head === false || preg_match('/%PDF-(\d\.\d)/', $head, $match) !== 1)
        {
            throw new RuntimeException(sprintf("Can't guess version. The file '%s' is a PDF file?", $file));
        }

        return $match[1];
    }
}
