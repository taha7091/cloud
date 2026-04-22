<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - {{ $sale->sale_number }}</title>
    <style>
        :root {
            --paper-width: 80mm;
            --content-width: 42ch;
        }

        body {
            margin: 0;
            padding: 0;
            background: #fff;
            color: #000;
            font-family: "Courier New", Courier, monospace;
            font-size: 12px;
            line-height: 1.25;
        }

        .receipt {
            width: var(--paper-width);
            max-width: var(--content-width);
            margin: 0 auto;
            padding: 8px 6px;
            box-sizing: border-box;
        }

        .center { text-align: center; }
        .right { text-align: right; }
        .muted { opacity: 0.9; }

        .line {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }

        .meta-row,
        .total-row,
        .payment-row {
            display: flex;
            justify-content: space-between;
            gap: 8px;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .items-table th,
        .items-table td {
            padding: 2px 0;
            vertical-align: top;
        }

        .col-item {
            width: 60%;
            overflow-wrap: anywhere;
            text-align: left;
        }

        .col-qty {
            width: 15%;
            text-align: center;
        }

        .col-total {
            width: 25%;
            text-align: right;
        }

        .strong { font-weight: 700; }

        @media print {
            body { width: var(--paper-width); }
            .receipt { width: 100%; max-width: none; padding: 0; }
        }

        @media (max-width: 360px) {
            :root {
                --paper-width: 58mm;
                --content-width: 32ch;
            }
            body { font-size: 11px; }
        }
    </style>
</head>
<body>
@php
    $receiptConfig = $receiptConfig ?? null;
    $headerCompanyName = optional($receiptConfig)->company_name
        ?? ($sale->branch->company->name ?? 'Hexila POS');

    $headerStreetAddress = optional($receiptConfig)->street_address
        ?? ($sale->branch->address ?? null);

    $headerCity = optional($receiptConfig)->city ?? null;

    $headerLine1 = optional($receiptConfig)->header_line_1 ?? null;
    $headerLine2 = optional($receiptConfig)->header_line_2 ?? null;
    $headerLine3 = optional($receiptConfig)->header_line_3 ?? null;

    $isCloudSale = method_exists($sale, 'cloudSaleItems');

    $items = $isCloudSale ? ($sale->cloudSaleItems ?? collect()) : ($sale->saleItems ?? collect());

    $paymentType = $sale->payment_method
        ?? ($sale->payments->first()->method ?? 'cash');

    $cashierName = $sale->user->name ?? 'N/A';

    $saleDate = $sale->sale_date ?? $sale->created_at;
@endphp

    <div class="receipt">
        <div class="center strong">{{ $headerCompanyName }}</div>
        @if($headerStreetAddress)<div class="center muted">{{ $headerStreetAddress }}</div>@endif
        @if($headerCity)<div class="center muted">{{ $headerCity }}</div>@endif
        @if($headerLine1)<div class="center muted">{{ $headerLine1 }}</div>@endif
        @if($headerLine2)<div class="center muted">{{ $headerLine2 }}</div>@endif
        @if($headerLine3)<div class="center muted">{{ $headerLine3 }}</div>@endif

        <div class="line"></div>

        <div class="meta-row"><span>Date:</span><span>{{ optional($saleDate)->format('Y-m-d') }}</span></div>
        <div class="meta-row"><span>Time:</span><span>{{ optional($saleDate)->format('H:i:s') }}</span></div>
        <div class="meta-row"><span>Invoice #:</span><span>{{ $sale->sale_number }}</span></div>

        <div class="line"></div>

        <table class="items-table">
            <thead>
                <tr>
                    <th class="col-item">Item Name</th>
                    <th class="col-qty">Qty</th>
                    <th class="col-total">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                    @php
                        $itemName = $item->product->name ?? 'Item';
                        $itemQty = rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ''), '0'), '.');
                        $itemTotal = $isCloudSale ? ($item->total_amount ?? 0) : ($item->total_price ?? 0);
                    @endphp
                    <tr>
                        <td class="col-item">{{ $itemName }}</td>
                        <td class="col-qty">{{ $itemQty }}</td>
                        <td class="col-total">${{ number_format((float) $itemTotal, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="line"></div>

        <div class="total-row"><span>Subtotal</span><span>${{ number_format((float) ($sale->subtotal ?? 0), 2) }}</span></div>
        @if((float) ($sale->tax_amount ?? 0) > 0)
            <div class="total-row"><span>Tax</span><span>${{ number_format((float) $sale->tax_amount, 2) }}</span></div>
        @endif
        <div class="total-row strong"><span>Total</span><span>${{ number_format((float) ($sale->total_amount ?? 0), 2) }}</span></div>

        <div class="line"></div>

        <div class="payment-row"><span>Payment Type</span><span>{{ ucfirst($paymentType) }}</span></div>
        <div class="payment-row"><span>Cashier Name</span><span>{{ $cashierName }}</span></div>

        <div class="line"></div>

        <div class="center">You have been served by Hexila POS</div>
        <div class="center strong">Thank you for your visit</div>
    </div>

    <script>
        window.onload = function() {
            window.print();
        };
    </script>
</body>
</html>
