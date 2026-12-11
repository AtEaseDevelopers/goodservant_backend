<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>{{config('app.name')}}</title>
    <style>
        @include('pdf.cjk_font')
        @page {
            margin-top: 30px;
            margin-bottom: 60px;
            margin-left: 30px;
            margin-right: 30px;
        }
        body {
            font-size: 11px;
            color: #000;
        }
        p { margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .ta-r { text-align: right; }
        .ta-c { text-align: center; }
        /* Letterhead and customer box print once, at the top of page 1 (the
           DO Summary List page starts without them). */
        .header { margin-bottom: 10px; }
        .letterhead p { text-align: center; font-size: 14px; }
        .letterhead .company-name { font-size: 22px; font-weight: bold; }
        .letterhead .company-name .reg-no { font-size: 14px; font-weight: normal; }
        .doc-title-wrap { position: relative; padding-top: 4px; }
        .doc-title {
            font-size: 24px;
            font-weight: bold;
            text-align: center;
            letter-spacing: 2px;
        }
        .doc-title-no {
            position: absolute;
            top: 4px;
            right: 0;
        }
        .info-boxes td { border: 1px solid #000; vertical-align: top; padding: 4px 6px; }
        .customer-box p { margin-bottom: 2px; }
        .customer-box .name { font-weight: normal; font-family: notosanssc, sans-serif; }
        .meta-box table td { border: none; padding: 1px 0; font-size: 10.5px; }
        .meta-box .label { width: 90px; }
        .meta-box .colon { width: 10px; }
        .item-table thead th {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            padding: 3px 4px;
            font-size: 10.5px;
            text-align: left;
        }
        .item-table tbody td {
            padding: 2px 4px;
            font-size: 10.5px;
            vertical-align: top;
        }
        .item-table .col-no { width: 8%; text-align: center; }
        .item-table .col-desc { width: 47%; }
        .item-table .col-qty { width: 12%; text-align: center; }
        .item-table .col-price { width: 15%; text-align: right; }
        .item-table .col-total { width: 18%; text-align: right; }
        .item-table thead th.col-no, .item-table thead th.col-qty { text-align: center; }
        .item-table thead th.col-price, .item-table thead th.col-total { text-align: right; }
        .footer-block { margin-top: 10px; }
        .amount-words-row td { border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 4px; vertical-align: top; }
        .total-box { border: 1px solid #000; padding: 4px 8px; font-weight: bold; }
        .notes { font-size: 10px; margin-top: 8px; }
        .signature-line { margin-top: 60px; border-top: 1px solid #000; width: 220px; font-size: 10px; font-weight: bold; text-align: center; padding-top: 2px; }
        .page-current:before { content: counter(page); }
        .do-summary { page-break-before: always; }
        .do-summary-title { font-size: 14px; font-weight: bold; text-align: center; margin-bottom: 2px; }
        .do-summary-ref { font-size: 10.5px; text-align: center; margin-bottom: 8px; font-family: notosanssc, DejaVu Sans, sans-serif; }
        .do-summary table { margin-bottom: 14px; }
        .do-summary th, .do-summary td { border: 1px solid #000; padding: 3px 4px; font-size: 10px; }
        .do-summary th { text-align: center; font-weight: bold; }
        .do-summary .col-date { width: 50px; white-space: nowrap; }
        .do-summary .col-do { width: 82px; }
        .do-summary .col-product { width: 52px; }
        .do-summary .qty { text-align: right; }
        .do-summary .total-row td { font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <table class="letterhead">
            <tr><td><p class="company-name">{{ $invoice['customer']['groupcompany']->name ?? config('invoice.name') }}</p></td></tr>
            <tr><td><p>{{ $invoice['customer']['groupcompany']->ssm ?? config('invoice.ssm') }}</p></td></tr>
            <tr><td><p>{{ $invoice['customer']['groupcompany']->address1 ?? config('invoice.address1') }}</p></td></tr>
            <tr><td><p>{{ $invoice['customer']['groupcompany']->address2 ?? config('invoice.address2') }}</p></td></tr>
            <tr><td><p>{{ $invoice['customer']['groupcompany']->address3 ?? config('invoice.address3') }}</p></td></tr>
            @if(config('invoice.phone'))
            <tr><td><p>TEL: {{ config('invoice.phone') }}</p></td></tr>
            @endif
        </table>

        <div class="doc-title-wrap">
            <p class="doc-title">INVOICE</p>
            <p class="doc-title-no">No. : {{ $invoice['invoiceno'] ?? '-' }}</p>
        </div>

        <table class="info-boxes">
            <tr>
                <td width="55%" class="customer-box">
                    <p class="name">{{ $invoice['customer']['company'] ?? '-' }}</p>
                    @if(!empty($invoice['customer']['address']))<p style="font-weight:normal; font-family: notosanssc, sans-serif;">{{ $invoice['customer']['address'] }}</p>@endif
                    @if(!empty($invoice['customer']['phone']))<p>TEL: {{ $invoice['customer']['phone'] }}</p>@endif
                </td>
                <td width="45%" class="meta-box">
                    @php
                        $paymentTermLabels = [1 => 'Cash', 2 => 'Credit', 3 => 'Online Banking (QR Code)', 4 => 'E-wallet', 5 => 'Cheque'];
                    @endphp
                    <table>
                        <tr><td class="label">Our D/O No.</td><td class="colon">:</td><td>{{ $sourceDoNo ?? '-' }}</td></tr>
                        <tr><td class="label">Terms</td><td class="colon">:</td><td>{{ $paymentTermLabels[$invoice['paymentterm']] ?? '-' }}</td></tr>
                        <tr><td class="label">Date</td><td class="colon">:</td><td>{{ $invoice['date'] ?? '-' }}</td></tr>
                        <tr><td class="label">Page</td><td class="colon">:</td><td><span class="page-current"></span> of {{ $totalPages }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <table class="item-table">
        <thead>
            <tr>
                <th class="col-no">Item</th>
                <th class="col-desc">Description</th>
                <th class="col-qty">Qty</th>
                <th class="col-price">U/ Price<br>RM</th>
                <th class="col-total">Total<br>RM</th>
            </tr>
        </thead>
        <tbody>
            @php
                $totalamount = 0;
                // The discount is a negative line on a hidden product: listed under the total box instead.
                $discountProductId = \App\Support\InvoiceDiscount::productId();
                $discountAmount = 0;
                // One line per product (and price), added up across all the
                // DOs; the DO Summary List page shows each DO's quantities.
                $itemRows = [];
            @endphp
            @foreach ($invoice['invoicedetail'] as $invoicedetail)
                @if((int) ($invoicedetail['product_id'] ?? 0) === $discountProductId)
                    @php $discountAmount += abs($invoicedetail['totalprice']); @endphp
                    @continue
                @endif
                @php
                    $totalamount += $invoicedetail['totalprice'];
                    $key = (int) $invoicedetail['product_id'] . '|' . number_format((float) $invoicedetail['price'], 4, '.', '');
                    if (!isset($itemRows[$key])) {
                        $itemRows[$key] = [
                            'name' => optional($invoicedetail->product)->name ?? '-',
                            'sequence' => (int) (optional($invoicedetail->product)->sequence ?? 0),
                            'price' => (float) $invoicedetail['price'],
                            'qty' => 0,
                            'total' => 0,
                        ];
                    }
                    $itemRows[$key]['qty'] += (float) $invoicedetail['quantity'];
                    $itemRows[$key]['total'] += (float) $invoicedetail['totalprice'];
                @endphp
            @endforeach
            @php
                uasort($itemRows, function ($a, $b) {
                    return [$a['sequence'], $a['name'], $a['price']] <=> [$b['sequence'], $b['name'], $b['price']];
                });
                $lineNo = 0;
            @endphp
            @foreach ($itemRows as $row)
                <tr>
                    <td class="col-no">{{ ++$lineNo }}.</td>
                    <td class="col-desc">{{ $row['name'] }}</td>
                    <td class="col-qty">{{ rtrim(rtrim(number_format($row['qty'], 2, '.', ','), '0'), '.') }}</td>
                    <td class="col-price">{{ number_format($row['price'], 2) }}</td>
                    <td class="col-total">{{ number_format($row['total'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer-block">
        <table>
            @if($discountAmount > 0)
            <tr>
                <td width="70%"></td>
                <td width="30%" class="ta-r">Subtotal &nbsp; {{ number_format($totalamount, 2) }}</td>
            </tr>
            <tr>
                <td width="70%"></td>
                <td width="30%" class="ta-r">Discount &nbsp; -{{ number_format($discountAmount, 2) }}</td>
            </tr>
            @php $totalamount = $totalamount - $discountAmount; @endphp
            @endif
            <tr class="amount-words-row">
                <td width="70%">{{ \App\Support\NumberToWords::ringgit($totalamount) }}</td>
                <td width="30%" class="total-box ta-r">Total &nbsp; {{ number_format($totalamount, 2) }}</td>
            </tr>
        </table>

        <div class="notes">
            <p>Notes :</p>
            <p>1. All cheques should be crossed and made payable to</p>
            <p>&nbsp;&nbsp;&nbsp;{{ $invoice['customer']['groupcompany']->name ?? config('invoice.name') }}</p>
            <p>2. Goods sold are neither returnable nor refundable. Otherwise a cancellation fee of 20% on purchase price will be imposed.</p>
        </div>

        @if(!empty($invoice['remark']))
        <p style="border-top: 1px dashed #000; margin-top: 10px; padding-top: 8px; font-size: 10.5px;">Remark : {{ $invoice['remark'] }}</p>
        @endif

        <div class="signature-line">Authorised Signature</div>
    </div>

    @if(!empty($doSummary))
    @php
        $fmtQty = function ($q) {
            return rtrim(rtrim(number_format((float) $q, 2, '.', ','), '0'), '.');
        };
    @endphp
    {{-- DO Summary List: the products of each Delivery Order in this invoice. --}}
    <div class="do-summary">
        <p class="do-summary-title">DO Summary List</p>
        <p class="do-summary-ref">Invoice No. : {{ $invoice['invoiceno'] ?? '-' }} &nbsp;&nbsp; {{ $invoice['customer']['company'] ?? '' }}</p>
        @foreach($doSummary['productChunks'] as $products)
        {{-- Same column widths in every table; a table with fewer products is narrower. --}}
        <table style="width: {{ round((140 + count($products) * 55) / 535 * 100, 2) }}%;">
            <thead>
                <tr>
                    <th class="col-date">Date</th>
                    <th class="col-do">D/O No.</th>
                    @foreach($products as $name)
                    <th class="col-product" style="font-family: notosanssc, DejaVu Sans, sans-serif;">{{ $name }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($doSummary['rows'] as $row)
                <tr>
                    <td class="col-date">{{ $row['date'] }}</td>
                    <td class="col-do">{{ $row['dono'] }}</td>
                    @foreach($products as $pid => $name)
                    <td class="qty">{{ isset($row['qty'][$pid]) ? $fmtQty($row['qty'][$pid]) : '' }}</td>
                    @endforeach
                </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="2">Total</td>
                    @foreach($products as $pid => $name)
                    <td class="qty">{{ $fmtQty($doSummary['totals'][$pid] ?? 0) }}</td>
                    @endforeach
                </tr>
            </tbody>
        </table>
        @endforeach
    </div>
    @endif
</body>
</html>
