<?php

declare(strict_types=1);

namespace Modules\Sales\Infrastructure\Pdf;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\HtmlString;
use Shared\Domain\ValueObject\Money;

/**
 * How the order PDF's view writes a number, an amount or a time: Latin digits always (owner, 2026-10-06), each
 * isolated left to right in a `<bdi dir="ltr">` - mPDF's bidi otherwise reorders "2026-12-17" inside Arabic
 * text. `bdi` is what mPDF reads `dir` on (Tag/InlineTag.php), not `span`. Sales' own copy of the approach
 * Ops' daily report uses: modules share no code.
 */
final readonly class OrderPdfFormat
{
    public function __construct(private string $locale) {}

    /** An amount with the currency's letters after it (ر.س, SAR). */
    public function money(Money $amount, int $exponent, string $letters): HtmlString
    {
        return new HtmlString(self::ltr($amount->format($exponent))->toHtml().' '.e($letters));
    }

    public function int(int $value): HtmlString
    {
        return self::ltr((string) $value);
    }

    public function dateTime(DateTimeImmutable $moment, string $zone): HtmlString
    {
        return self::ltr($moment->setTimezone(new DateTimeZone($zone))->format('Y-m-d H:i'));
    }

    /** A basis-points rate as a percentage: 1500 reads 15%, 1250 reads 12.5%. */
    public function percent(int $basisPoints): HtmlString
    {
        $text = rtrim(rtrim(number_format($basisPoints / 100, 2, '.', ''), '0'), '.');

        return self::ltr($text.'%');
    }

    /** Text that reads left to right whatever the page's direction: a code, a phone, an email, a link. */
    public static function ltr(string $text): HtmlString
    {
        return new HtmlString('<bdi dir="ltr">'.self::inert(e($text)).'</bdi>');
    }

    public function text(?string $ar, ?string $en): string
    {
        return $this->locale === 'en' && ($en ?? '') !== '' ? (string) $en : (string) ($ar ?? $en ?? '');
    }

    /** Text people wrote, escaped and with mPDF's "{PAGENO}"-style placeholders made inert. */
    public static function safe(string $text): HtmlString
    {
        return new HtmlString(self::inert(e($text)));
    }

    /** Text with line breaks (a formatted address): escaped and inert, each newline a `<br>`. */
    public static function lines(string $text): HtmlString
    {
        return new HtmlString(nl2br(self::inert(e($text)), false));
    }

    /** Each "{" in a run of its own, so no mPDF placeholder ("{PAGENO}", "{nb}") matches text a person typed. */
    public static function inert(string $html): string
    {
        return str_replace('{', '<span style="letter-spacing: 0.01pt">{</span>', $html);
    }
}
