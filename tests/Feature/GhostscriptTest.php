<?php

declare(strict_types=1);

use Softplaceweb\PdfMerger\Converter\GhostscriptConverter;
use Softplaceweb\PdfMerger\Converter\GhostscriptConverterCommand;
use Softplaceweb\PdfMerger\Guesser\RegexGuesser;
use Softplaceweb\PdfMerger\PdfMergerServiceProvider;

it('passes the files to Ghostscript as arguments, after -dSAFER', function (): void {
    expect((new GhostscriptConverterCommand('gs  -dCompatibilityLevel=%s -dBATCH '))->arguments('/in.pdf', '/out.pdf', '1.4'))
        ->toBe(['gs', '-dSAFER', '-dCompatibilityLevel=1.4', '-dBATCH', '-o', '/out.pdf', '-f', '/in.pdf'])
        ->and((new GhostscriptConverterCommand('gs -dSAFER -dBATCH'))->arguments('/in.pdf', '/out.pdf', '1.4'))
        ->toBe(['gs', '-dSAFER', '-dBATCH', '-o', '/out.pdf', '-f', '/in.pdf']);
});

it('refuses an empty Ghostscript command', function (): void {
    new GhostscriptConverterCommand(' ');
})->throws(RuntimeException::class, 'The Ghostscript command is empty.');

it('does not let the shell read the file names', function (): void {
    $file = $this->dir().'/a $(touch pwned) `touch pwned2`; touch pwned3.pdf';
    copy(testPdf(8), $file);

    (new GhostscriptConverter(new GhostscriptConverterCommand))->convert($file, '1.4');

    expect((new RegexGuesser)->guess($file))->toBe('1.4')
        ->and(glob($this->dir().'/pwned*') ?: [])->toBeEmpty()
        ->and(glob(getcwd().'/pwned*') ?: [])->toBeEmpty();
});

it('reports the errors of Ghostscript and removes its temporary file', function (): void {
    $tmp = $this->dir().'/tmp';
    mkdir($tmp);

    expect(fn (): mixed => (new GhostscriptConverter(new GhostscriptConverterCommand, tmp: $tmp))->convert($this->dir().'/missing.pdf', '1.4'))
        ->toThrow(RuntimeException::class)
        ->and(glob($tmp.'/*'))->toBe([]);
});

it('refuses an empty result and removes its temporary file', function (): void {
    $tmp = $this->dir().'/tmp';
    mkdir($tmp);

    expect(fn (): mixed => (new GhostscriptConverter(new GhostscriptConverterCommand('true'), tmp: $tmp))->convert(testPdf(8), '1.4'))
        ->toThrow(RuntimeException::class, 'is empty.')
        ->and(glob($tmp.'/*'))->toBe([])
        ->and((new RegexGuesser)->guess(testPdf(8)))->toBe('1.7');
});

it('refuses to guess the version of a file that is not a PDF', function (string $name): void {
    file_put_contents($this->dir().'/text.txt', 'hello');

    (new RegexGuesser)->guess($this->dir().'/'.$name);
})->with(['text.txt', 'missing.pdf'])->throws(RuntimeException::class, "Can't guess version.");

it('provides the merger to the facade', function (): void {
    expect((new PdfMergerServiceProvider(app()))->provides())->toBe(['PdfMerger']);
});
