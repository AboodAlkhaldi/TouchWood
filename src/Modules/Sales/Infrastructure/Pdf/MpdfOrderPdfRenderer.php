<?php

declare(strict_types=1);

namespace Modules\Sales\Infrastructure\Pdf;

use Illuminate\Contracts\View\Factory;
use Modules\Sales\Application\Query\OrderPdf\OrderPdfRenderer;
use Modules\Sales\Application\Query\OrderPdf\OrderPdfView;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * An order's PDF through mPDF (changes-2026-12.md §6): the view `sales::order-pdf` in the language picked at
 * download, Arabic right to left, whatever the panel's. The font is the site's own, IBM Plex Sans Arabic
 * (TrueType files in resources/fonts, with their licence): it draws Arabic and Latin letters and digits.
 * Sales' own copy of the setup Ops' daily report uses - modules share no code.
 */
final readonly class MpdfOrderPdfRenderer implements OrderPdfRenderer
{
    /** The name the view's CSS uses for the font. */
    public const string FONT = 'ibmplexsansarabic';

    public function __construct(private Factory $views) {}

    public function render(OrderPdfView $order, string $locale): string
    {
        $locale = $locale === 'en' ? 'en' : 'ar';
        $html = $this->views->make('sales::order-pdf', [
            'order' => $order,
            'locale' => $locale,
            'rtl' => $locale === 'ar',
            'f' => new OrderPdfFormat($locale),
            'logo' => public_path('icons/email-logo.png'),
        ])->render();

        $pdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'fontDir' => [resource_path('fonts/ibm-plex-sans-arabic')],
            'fontdata' => [
                self::FONT => [
                    'R' => 'IBMPlexSansArabic-Regular.ttf',
                    'B' => 'IBMPlexSansArabic-Bold.ttf',
                    // Its own shaping tables: joined Arabic letters, lam-alef, kashida to justify.
                    'useOTL' => 0xFF,
                    'useKashida' => 75,
                ],
            ],
            'default_font' => self::FONT,
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 12,
            'margin_bottom' => 16,
            'margin_footer' => 7,
            'tempDir' => storage_path('framework/mpdf'),
            'shrink_tables_to_fit' => 0,
        ]);
        $pdf->SetDirectionality($locale === 'ar' ? 'rtl' : 'ltr');
        $pdf->SetTitle(trans('sales::order_pdf.title', ['number' => $order->number], $locale));
        $pdf->SetHTMLFooter($this->views->make('sales::order-pdf-footer', ['locale' => $locale, 'number' => $order->number])->render());
        $pdf->WriteHTML($html);

        return $pdf->Output('', Destination::STRING_RETURN);
    }
}
