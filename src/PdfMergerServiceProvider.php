<?php

declare(strict_types=1);

namespace Softplaceweb\PdfMerger;

use Illuminate\Support\ServiceProvider;

/**
 * Registra PdfMerger per la facade. La vecchia configurazione di TCPDF (config/pdf-merger.php) non si legge più:
 * se un'app l'ha pubblicata, resta lì senza effetti.
 */
final class PdfMergerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('PdfMerger', fn (): PdfMerger => new PdfMerger);
    }

    /**
     * @return list<string>
     */
    public function provides(): array
    {
        return ['PdfMerger'];
    }
}
