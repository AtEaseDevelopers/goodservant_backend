<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        @include('pdf.cjk_font')
        @page { margin: 30px; }
        body { font-size: 11px; color: #000; }
        p { margin: 0; }
        .title { font-size: 16px; font-weight: bold; text-align: center; margin-bottom: 2px; }
        .ref { font-size: 11px; text-align: center; margin-bottom: 10px; font-family: notosanssc, DejaVu Sans, sans-serif; }
        table { border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #000; padding: 3px 4px; font-size: 10px; }
        th { text-align: center; font-weight: bold; }
        .col-date { width: 50px; white-space: nowrap; }
        .col-do { width: 82px; }
        .col-product { width: 52px; font-family: notosanssc, DejaVu Sans, sans-serif; }
        .qty { text-align: right; }
        .total-row td { font-weight: bold; }
    </style>
</head>
<body>
    @php
        $fmtQty = function ($q) {
            return rtrim(rtrim(number_format((float) $q, 2, '.', ','), '0'), '.');
        };
    @endphp
    <p class="title">DO Summary List</p>
    <p class="ref">{{ $customer->company ?? '-' }} &nbsp;&nbsp; {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}</p>

    @if(empty($summary))
        <p>No delivery orders.</p>
    @else
        @foreach($summary['productChunks'] as $products)
        {{-- Same column widths in every table; a table with fewer products is narrower. --}}
        <table style="width: {{ round((140 + count($products) * 55) / 535 * 100, 2) }}%;">
            <thead>
                <tr>
                    <th class="col-date">Date</th>
                    <th class="col-do">D/O No.</th>
                    @foreach($products as $name)
                    <th class="col-product">{{ $name }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($summary['rows'] as $row)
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
                    <td class="qty">{{ $fmtQty($summary['totals'][$pid] ?? 0) }}</td>
                    @endforeach
                </tr>
            </tbody>
        </table>
        @endforeach
    @endif
</body>
</html>
