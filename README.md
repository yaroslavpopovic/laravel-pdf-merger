# Laravel PDF Merger based on FPDI
[![Latest Stable Version](https://poser.pugx.org/yaroslavpopovic/laravel-pdf-merger/v/stable)](https://packagist.org/packages/yaroslavpopovic/laravel-pdf-merger) [![Total Downloads](https://poser.pugx.org/yaroslavpopovic/laravel-pdf-merger/downloads)](https://packagist.org/packages/yaroslavpopovic/laravel-pdf-merger) [![License](https://poser.pugx.org/yaroslavpopovic/laravel-pdf-merger/license)](https://packagist.org/packages/yaroslavpopovic/laravel-pdf-merger)

> Fork of [`softplaceweb/laravel-10-pdf-merger`](https://github.com/SoftPlaceWeb/laravel-10-pdf-merger) with support for Laravel 11, 12 and 13.

A simple [Laravel](http://www.laravel.com) service provider that merges PDF's in your Laravel application with [FPDI](https://www.setasign.com/products/fpdi/about/) on [FPDF](http://www.fpdf.org/).

Compatibility from 1.3 to 1.7 versions: a PDF above 1.4 is converted to 1.4 through Ghostscript before merging, **overwriting the file you pass**, because the free FPDI parser does not read compressed cross-reference streams. Pass a copy if you need to keep the original.

The merged PDF has the highest version among the merged files (1.4 at most after the conversion).

## Requirements

- PHP 8.2+
- Laravel 11, 12 or 13
- Ghostscript (`gs` command on Linux)

## Installation

```
composer require yaroslavpopovic/laravel-pdf-merger
```

That's it! You're good to go.

Here is a little example:

```php
use Softplaceweb\PdfMerger\Facades\PdfMerger;

PdfMerger::addPDF('path/to/pdf1.pdf', 1)
->addPDF('path/to/pdf2.pdf', 'all')
->merge()
->save('new_file_name.pdf', 'browser');
```

Pages are a list like `'1,3,6, 12-16'`, or `'all'`. `save()` writes to a file (`'file'`, the default), returns the PDF (`'string'`), forces a download (`'download'`) or sends it inline to the browser (any other mode).

or sending pdf's as array ...

```php
use Softplaceweb\PdfMerger\Facades\PdfMerger;

PdfMerger::addPDF([
    [
        'filePath' => 'path/to/pdf1.pdf',
        'pages'    => 1,
    ],
    [
        'filePath' => 'path/to/pdf2.pdf',
    ],
])
->merge()
->save('new_file_name.pdf', 'browser');
```

Metadata go in `merge()` or `duplexMerge()`: only `title`, `author`, `subject`, `keywords` and `creator` are written, any other key is ignored.

```php
PdfMerger::init()->addPDF('a.pdf')->merge(meta: ['title' => 'Invoice', 'author' => 'ACME'])->save('invoice.pdf');
```

## Ghostscript

The conversion runs `gs` with the arguments in an array, never through a shell, and always with `-dSAFER`. `PdfMerger::setGhostscript()` changes the command: it is split on spaces (no quotes), `%s` is the PDF version, and the output and input files are appended.

## Upgrading from 2.0

3.0 no longer depends on TCPDF, which Composer blocks for security advisories (among them an SSRF fixed only in TCPDF 7). The merge API is unchanged. What is gone:

 * `config/pdf-merger.php` and the `tcpdf.*` keys: a published copy is ignored.
 * The `TCPDF`, `TCPDFHelper` and `FpdiTCPDFHelper` classes, header and footer callbacks, `TCPDF::changeFormat()`.
 * `$meta` keys other than the five above: they used to call any `set*` method of TCPDF.
 * Pages are validated: `'1-'`, `'a'` or a page that is not in the file throw a `RuntimeException`.

## Testing

```
docker compose run --rm php composer install
docker compose run --rm php composer lint
docker compose run --rm php composer test-coverage
```

## Credits

 * [oriceon/laravel-pdf-merger](https://github.com/oriceon/laravel-pdf-merger)
 * [DALTCORE/lara-pdf-merger](https://github.com/DALTCORE/lara-pdf-merger)
 * [anton-am/pdf-version-converter](https://github.com/Anton-Am/pdf-version-converter)
