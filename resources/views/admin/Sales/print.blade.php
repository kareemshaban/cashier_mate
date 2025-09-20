<!DOCTYPE html>
@php
    $isRTL = app()->getLocale() === 'ar';
@endphp

<html lang="{{ app()->getLocale() }}" dir="{{ $isRTL ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <title>فاتورة رقم {{ $doc->bill_number }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700&display=swap" rel="stylesheet">
    <style>
        @page {
            size: 79mm auto;
            margin: 0;
        }

        body {
            font-family: 'Tajawal', sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 0;
            direction: {{ $isRTL ? 'rtl' : 'ltr' }};
            text-align: {{ $isRTL ? 'right' : 'left' }};
            width: 79mm;
        }

        .receipt {
            width: 100%;
            padding: 5mm 3mm;
            box-sizing: border-box;
        }

        /* === HEADER === */
        .header {
            display: flex;
            flex-direction: {{ $isRTL ? 'row-reverse' : 'row' }};
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
            gap: 10px;
        }

        .logo img {
            height: 80px;
            width: 80px;
        }

        .header-info {
            flex: 1;
            font-size: 12px;
            line-height: 1.5;
            text-align: {{ $isRTL ? 'right' : 'left' }};
        }

        .header-info h2 {
            margin: 0 0 5px 0;
            font-size: 16px;
        }

        /* === TABLE === */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        table th, table td {
            border-bottom: 1px dashed #000;
            padding: 4px;
            text-align: center;
        }

        /* === TOTALS === */
        .totals {
            margin-top: 10px;
            font-size: 12px;
        }

        .totals table {
            width: 100%;
        }

        .totals td {
            padding: 4px 0;
        }

        /* === NOTES === */
        .notes {
            margin-top: 10px;
            font-size: 11px;
            border-top: 1px dashed #000;
            padding-top: 5px;
        }

        /* === PRINT === */
        .no-print {
            display: none;
        }

        @media print {
            .no-print {
                display: none !important;
            }
        }
        .custom-header-text,
        .custom-footer-text {
            text-align: center;
            font-size: 12px;
            line-height: 1.4;
        }
    </style>
</head>
<body onload="window.print()">
    <div class="receipt">
        <div class="custom-header-text" style="text-align: center; margin-bottom: 5px;">
            <div><strong>Girly Store</strong></div>
            <div>دسوق شارع السينما</div>
            <div>01096380268</div>
        </div>

        <!-- Header Section -->
        <div class="header">
            <div class="logo">
                <img src="{{ asset('assets/img/girly.jpg') }}" alt="Logo">
            </div>
            <div class="header-info">
                <h2>فاتورة بيع</h2>
                <div><strong>رقم الفاتورة:</strong> {{ $doc->bill_number }}</div>
                <div><strong>التاريخ:</strong> {{ \Carbon\Carbon::parse($doc->date)->format('d-m-Y') }}</div>
                <div><strong>العميل:</strong> {{ $doc->client_name ?? '-' }}</div>
            </div>
        </div>

        <!-- Items Table -->
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>الصنف</th>
                    <th>الكمية</th>
                    <th>السعر</th>
                    <th>الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                @foreach($details as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $item->item_code }} - {{ $item->item_name }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ number_format($item->price, 2) }}</td>
                        <td>{{ number_format($item->total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Totals -->
        <div class="totals">
            <table>
                <tr>
                    <td><strong>الإجمالي:</strong></td>
                    <td>{{ number_format($doc->total, 2) }}</td>
                </tr>
                <tr>
                    <td><strong>الخصم:</strong></td>
                    <td>
                        {{ number_format($doc->discount, 2) }}
                        ({{ number_format($doc->discount_percent, 2) }}%)
                    </td>
                </tr>
                <tr>
                    <td><strong>الصافي:</strong></td>
                    <td><strong>{{ number_format($doc->net, 2) }}</strong></td>
                </tr>
            </table>
        </div>

        <!-- Notes -->
        @if($doc->notes)
        <div class="notes">
            <strong>ملاحظات:</strong><br>
            {{ $doc->notes }}
        </div>
        @endif
        <div class="custom-footer-text" style="text-align: center; margin-top: 10px; font-size: 11px; border-top: 1px dashed #000; padding-top: 5px;">
            <div>شكراً لتسوقكم معنا</div>
            <div>الاسترجاع والاستبدال في خلال 24 ساعة</div>
        </div>

        <div class="qr-codes" style="text-align: center; margin-top: 10px;">
        <div style="display: inline-block; margin: 0 10px;">
            <img src="{{asset('assets/img/faceQr.png')}}" alt="QR Code 1" width="80" height="80">

        </div>

        <div style="display: inline-block; margin: 0 10px;">
            <img src="{{ asset('assets/img/instaQr.png') }}" alt="QR Code 2" width="80" height="80">

        </div>
    </div>


    </div>

    <!-- Print Button (Hidden in print) -->
    <div class="no-print" style="text-align: center; margin-top: 20px;">
        <button onclick="window.print()">طباعة</button>
    </div>
</body>
</html>
