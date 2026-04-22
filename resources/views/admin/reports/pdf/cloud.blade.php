<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Cloud Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        h2 { margin: 0 0 8px 0; font-size: 16px; }
        .meta { margin-bottom: 10px; }
        .summary { margin: 8px 0 12px 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 6px; text-align: left; }
        th { background: #f3f4f6; }
    </style>
</head>
<body>
    @php($rawIdentifierColumns = ['invoice_no', 'pos_receipt', 'sale_number'])
    <h2>Cloud Report: {{ ucwords(str_replace('_', ' ', $report)) }}</h2>
    <div class="meta">
        Period: {{ $startDate->format('Y-m-d') }} to {{ $endDate->format('Y-m-d') }}
    </div>

    @if(!empty($summary))
        <div class="summary">
        @if(isset($summary['pos_refunds_synced']))
        <div>POS App Refunds Synced to Cloud: {{ $summary['pos_refunds_synced'] }}</div>
        <div>Total Refunds: {{ $summary['total_refunds'] }}</div>
        <div>Total Refund Amount: {{ $baseSymbol ?? '$' }}{{ number_format($summary['total_refund_amount'] ?? 0, 2) }}</div>
        @else
        <div>Total Sales: {{ $baseSymbol ?? '$' }}{{ number_format($summary['total_sales'] ?? 0, 2) }}</div>
        <div>Total Tax Collected: {{ $baseSymbol ?? '$' }}{{ number_format($summary['total_tax_collected'] ?? 0, 2) }}</div>
        <div>Net Revenue: {{ $baseSymbol ?? '$' }}{{ number_format($summary['net_revenue'] ?? 0, 2) }}</div>
        @endif
        </div>
    @endif

    <table>
        <thead>
            <tr>
                @forelse($columns as $col)
                    <th>{{ ucwords(str_replace('_', ' ', $col)) }}</th>
                @empty
                    <th>No Data</th>
                @endforelse
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($columns as $col)
                        @php
                            $value = $row[$col] ?? '';
                            if (is_array($value) || is_object($value)) {
                                $value = json_encode($value, JSON_UNESCAPED_UNICODE);
                            } elseif ($value === null) {
                                $value = '';
                            } elseif (is_bool($value)) {
                                $value = $value ? 'Yes' : 'No';
                            } elseif (in_array($col, $rawIdentifierColumns, true)) {
                                $value = (string) $value;
                            } elseif (is_numeric($value)) {
                                $value = number_format((float)$value, 2);
                            }
                        @endphp
                        <td>{{ $value }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ max(count($columns), 1) }}">No data found for selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
