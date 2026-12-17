<table width="100%" style="border-top: 0.6pt solid #dcdfe1; font-size: 7.5pt; color: #87949a;">
    <tr>
        <td style="padding-top: 4pt;">TouchWood · {{ __('sales::order_pdf.title', ['number' => $number], $locale) }}</td>
        <td style="padding-top: 4pt; text-align: {{ $locale === 'ar' ? 'left' : 'right' }};">{{ __('sales::order_pdf.page', [], $locale) }} <bdi dir="ltr">{PAGENO}</bdi> {{ __('sales::order_pdf.of', [], $locale) }} <bdi dir="ltr">{nbpg}</bdi></td>
    </tr>
</table>
