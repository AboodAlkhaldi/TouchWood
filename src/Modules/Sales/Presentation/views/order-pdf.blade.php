{{--
| An order's PDF (changes-2026-12.md §6), drawn by mPDF: tables for layout (mPDF has no flexbox or grid),
| TouchWood's colours from resources/css/themes.css (navy, copper, cream), every number, code, phone and
| link in a left-to-right span through OrderPdfFormat. Sales' own copy of the daily report's setup.
--}}
@php
    $w = static fn (string $key, array $replace = []): string => __('sales::order_pdf.'.$key, $replace, $locale);
    $a = static fn (string $key): string => __('sales::admin_orders.'.$key, [], $locale);
    $start = $rtl ? 'right' : 'left';
    $end = $rtl ? 'left' : 'right';
    $zone = $order->timezone;
    $letters = $f->text($order->currencyLettersAr, $order->currencyLettersEn);
    $money = static fn ($amount) => $f->money($amount, $order->exponent, $letters);
    $shipped = $order->carrierAr !== null || $order->carrierEn !== null;
    $carrier = $shipped ? $f->text($order->carrierAr, $order->carrierEn) : $f->text($order->orderedCarrierAr, $order->orderedCarrierEn);
    // A dealership order (changes-2026-12.md §3.4): its dealership in place of a carrier, no tracking.
    $delivery = $order->extra?->delivery;
    $byDealership = $delivery !== null && $delivery->byDealership;
@endphp
<html dir="{{ $rtl ? 'rtl' : 'ltr' }}" lang="{{ $locale }}">
<head>
<style>
    body { font-family: ibmplexsansarabic; font-size: 9pt; color: #0b2031; }
    table { border-collapse: collapse; }
    .header { width: 100%; background-color: #02365e; color: #ffffff; }
    .header td { padding: 10pt 12pt; vertical-align: middle; }
    .htitle { font-size: 17pt; font-weight: bold; color: #ffffff; }
    .hstore { font-size: 11pt; color: #dca071; font-weight: bold; padding-top: 2pt; }
    .hmeta { font-size: 8.5pt; color: #c9d9e6; line-height: 1.5; }
    .rule { height: 3pt; background-color: #864720; }
    h2 { font-size: 10.5pt; color: #02365e; margin: 13pt 0 4pt 0; padding-bottom: 3pt; border-bottom: 0.8pt solid #dcdfe1; }
    .facts { width: 100%; }
    .facts td { padding: 3pt 6pt; border-bottom: 0.5pt solid #eceff1; vertical-align: top; }
    .facts td.k { color: #53626b; width: 30%; }
    .data { width: 100%; }
    .data th { background-color: #02365e; color: #ffffff; font-size: 8pt; font-weight: bold; padding: 4pt 6pt; text-align: {{ $start }}; }
    .data th.n { text-align: {{ $end }}; }
    .data td { padding: 4pt 6pt; border-bottom: 0.5pt solid #dcdfe1; vertical-align: top; }
    .data td.n { text-align: {{ $end }}; white-space: nowrap; }
    .data tr.alt td { background-color: #f7f8f9; }
    .data tr { page-break-inside: avoid; }
    .totals { width: 55%; margin-{{ $start }}: 45%; }
    .totals td { padding: 3pt 6pt; border-bottom: 0.5pt solid #eceff1; }
    .totals td.n { text-align: {{ $end }}; white-space: nowrap; }
    .totals tr.grand td { font-weight: bold; font-size: 10.5pt; background-color: #e7f0f8; border-top: 0.8pt solid #02365e; border-bottom: none; }
    .muted { color: #87949a; }
    .small { font-size: 7.6pt; }
    .code { font-size: 8pt; }
    .note { font-size: 8.5pt; color: #815d2c; background-color: #fef4e4; padding: 5pt 7pt; }
    .pend { color: #815d2c; font-weight: bold; }
</style>
</head>
<body>

<table class="header">
    <tr>
        <td width="62"><img src="{{ $logo }}" width="50" height="50"></td>
        <td>
            <div class="htitle">{{ $w('heading') }} {!! $f::ltr($order->number) !!}</div>
            <div class="hstore">{!! $f::safe($f->text($order->storeNameAr, $order->storeNameEn)) !!}</div>
        </td>
        <td class="hmeta" style="text-align: {{ $end }};" width="170">
            <b style="color: #ffffff; font-size: 10pt;">{!! $f->dateTime($order->placedAt, $zone) !!}</b><br>
            {{ $a('status.'.$order->status) }}
        </td>
    </tr>
</table>
<div class="rule"></div>

<h2>{{ $w('order') }}</h2>
<table class="facts">
    <tr><td class="k">{{ $w('store') }}</td><td>{!! $f::safe($f->text($order->storeNameAr, $order->storeNameEn)) !!}</td></tr>
    <tr><td class="k">{{ $w('number') }}</td><td>{!! $f::ltr($order->number) !!}</td></tr>
    <tr><td class="k">{{ $w('placed') }}</td><td>{!! $f->dateTime($order->placedAt, $zone) !!}</td></tr>
    <tr><td class="k">{{ $w('status') }}</td><td>{{ $a('status.'.$order->status) }} · {{ $a('shipment.'.$order->shipment) }} · {{ $a('payment.'.$order->payment) }}</td></tr>
    <tr><td class="k">{{ $w('audience') }}</td><td>{{ $a('audience.'.$order->audience) }}</td></tr>
    @if ($order->extra?->placedBy !== null)
        <tr><td class="k">{{ $w('placed_by') }}</td><td>@if ($order->extra->placedBy === ''){{ $w('placed_by_team') }}@else{!! $f::safe($order->extra->placedBy) !!}@endif</td></tr>
    @endif
</table>

<h2>{{ $w('customer') }}</h2>
<table class="facts">
    <tr><td class="k">{{ $w('name') }}</td><td>{!! $f::safe($order->contactName) !!}</td></tr>
    <tr><td class="k">{{ $w('phone') }}</td><td>{!! $f::ltr($order->contactPhone) !!}</td></tr>
    @if ($order->contactEmail !== null)
        <tr><td class="k">{{ $w('email') }}</td><td>{!! $f::ltr($order->contactEmail) !!}</td></tr>
    @endif
</table>

<h2>{{ $w('address') }}</h2>
<table class="facts">
    @if ($order->recipientName !== '')
        <tr><td class="k">{{ $w('recipient') }}</td><td>{!! $f::safe($order->recipientName) !!}</td></tr>
    @endif
    <tr><td class="k">{{ $w('address') }}</td><td>{!! $f::lines($order->address) !!}</td></tr>
    @if ($order->mapLink !== null)
        <tr><td class="k">{{ $w('map') }}</td><td><a href="{{ $order->mapLink }}">{!! $f::ltr($order->mapLink) !!}</a></td></tr>
    @endif
</table>

<h2>{{ $w('lines') }}</h2>
<table class="data">
    <thead>
        <tr>
            <th>{{ $w('product') }}</th>
            <th>{{ $w('code') }}</th>
            <th>{{ $w('mode') }}</th>
            <th class="n">{{ $w('quantity') }}</th>
            <th class="n">{{ $w('unit_price') }}</th>
            <th class="n">{{ $w('line_total') }}</th>
        </tr>
    </thead>
    <tbody>
    @foreach ($order->lines as $line)
        @php
            $values = array_map(static fn (array $value): string => $f->text($value['attributeAr'], $value['attributeEn']).': '.$f->text($value['valueAr'], $value['valueEn']), $line->values);
        @endphp
        <tr @class(['alt' => $loop->even])>
            <td>
                {!! $f::safe($f->text($line->nameAr, $line->nameEn)) !!}@if ($line->gift) <b class="pend">({{ $w('gift') }})</b>@endif
                @if ($values !== [])<br><span class="small muted">{!! $f::safe(implode(' · ', $values)) !!}</span>@endif
            </td>
            <td class="code">{!! $f::ltr($line->code) !!}</td>
            <td>{{ $a('mode.'.$line->mode) }}<br><span class="small muted">{{ $a('unit.'.$line->saleUnit) }}</span></td>
            <td class="n">{!! $f->int($line->quantity) !!}</td>
            <td class="n">{!! $money($line->unit) !!}</td>
            <td class="n">{!! $money($line->total) !!}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<br>
<table class="totals">
    <tr><td>{{ $w('subtotal') }}</td><td class="n">{!! $money($order->grossSubtotal) !!}</td></tr>
    @if ($order->netSubtotal->minorUnits !== $order->grossSubtotal->minorUnits)
        <tr><td>{{ $w('after_discounts') }}</td><td class="n">{!! $money($order->netSubtotal) !!}</td></tr>
    @endif
    @if ($order->couponDiscount->minorUnits > 0 || $order->couponCode !== null)
        <tr><td>{{ $w('coupon') }}@if ($order->couponCode !== null) {!! $f::ltr($order->couponCode) !!}@endif</td><td class="n">- {!! $money($order->couponDiscount) !!}</td></tr>
    @endif
    @if ($order->pointsUsed > 0 || $order->pointsDiscount->minorUnits > 0)
        <tr><td>{{ $w('points') }} ({!! $f->int($order->pointsUsed) !!})</td><td class="n">- {!! $money($order->pointsDiscount) !!}</td></tr>
    @endif
    <tr><td>{{ $w('goods') }}</td><td class="n">{!! $money($order->goodsTotal) !!}</td></tr>
    <tr><td>{{ $w('shipping') }}</td><td class="n">@if ($order->shippingFeePending)<span class="pend">{{ $w('fee_pending') }}</span>@elseif ($byDealership && $delivery->feeAgreed)<span class="pend">{{ $w('fee_agreed') }}</span>@else{!! $money($order->shipping) !!}@endif</td></tr>
    <tr><td>{{ $w('vat') }} ({!! $f->percent($order->vatRateBasisPoints) !!})</td><td class="n">{!! $money($order->vat) !!}</td></tr>
    <tr class="grand"><td>{{ $w('total') }}</td><td class="n">{!! $money($order->total) !!}</td></tr>
</table>

<h2>{{ $w('money') }}</h2>
<table class="facts">
    <tr><td class="k">{{ $w('way_to_pay') }}</td><td>{{ $a('way.'.$order->wayToPay->value) }}</td></tr>
    <tr><td class="k">{{ $w('paid') }}</td><td>{!! $money($order->paid) !!}</td></tr>
    <tr><td class="k">{{ $w('due') }}</td><td>{!! $money($order->due) !!}</td></tr>
    <tr><td class="k">{{ $w('refunded') }}</td><td>{!! $money($order->refunded) !!}</td></tr>
    @if ($delivery !== null)
        <tr><td class="k">{{ $w('money_to') }}</td><td>{{ $w('money_to_'.$delivery->moneyTo) }}</td></tr>
    @endif
</table>

<h2>{{ $w('delivery') }}</h2>
<table class="facts">
    <tr><td class="k">{{ $w('shipment') }}</td><td>{{ $byDealership ? $a('dealership_shipment.'.$order->shipment) : $a('shipment.'.$order->shipment) }}@if ($order->shippedAt !== null) · {!! $f->dateTime($order->shippedAt, $zone) !!}@endif</td></tr>
    @if ($byDealership)
        <tr><td class="k">{{ $w('delivered_by') }}</td><td>{{ $w('by_dealership') }}</td></tr>
        @if ($delivery->toArrange())
            <tr><td class="k">{{ $w('dealership') }}</td><td><span class="pend">{{ $w('to_arrange') }}</span></td></tr>
        @else
            <tr><td class="k">{{ $w('dealership') }}</td><td>{!! $f::safe($f->text((string) $delivery->nameAr, (string) $delivery->nameEn)) !!}</td></tr>
            @if ($delivery->phones !== [])
                <tr><td class="k">{{ $w('dealership_phones') }}</td><td>{!! $f::ltr(implode('  ·  ', $delivery->phones)) !!}</td></tr>
            @endif
        @endif
        <tr><td class="k">{{ $w('shipping') }}</td><td>@if ($order->shippingFeePending)<span class="pend">{{ $w('fee_pending') }}</span>@elseif ($delivery->feeAgreed){{ $w('fee_agreed') }}@else{!! $money($order->shipping) !!}@endif</td></tr>
    @elseif ($carrier !== '')
        <tr><td class="k">{{ $shipped ? $w('shipped_with') : $w('ordered_with') }}</td><td>{!! $f::safe($carrier) !!}</td></tr>
    @endif
    @if ($order->shippingFeePending && ! $byDealership)
        <tr><td class="k">{{ $w('shipping') }}</td><td><span class="pend">{{ $w('fee_pending') }}</span></td></tr>
    @endif
    @if ($order->trackingNumber !== null)
        <tr><td class="k">{{ $w('tracking_number') }}</td><td>{!! $f::ltr($order->trackingNumber) !!}</td></tr>
    @endif
    @if ($order->trackingLink !== null)
        <tr><td class="k">{{ $w('tracking_link') }}</td><td><a href="{{ $order->trackingLink }}">{!! $f::ltr($order->trackingLink) !!}</a></td></tr>
    @endif
</table>

@if ($order->customerNote !== null && $order->customerNote !== '')
    <h2>{{ $w('note') }}</h2>
    <div class="note">{!! $f::safe($order->customerNote) !!}</div>
@endif

</body>
</html>
