<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; }
        h1 { font-size: 20px; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f5f5f5; }
        .meta { margin-top: 8px; }
        .totals { margin-top: 16px; text-align: right; }
    </style>
</head>
<body>
    <h1>Invoice {{ $invoice->number }}</h1>
    <div class="meta">
        <div>Status: {{ $invoice->status->value }}</div>
        <div>Customer: {{ $invoice->customer?->name }}</div>
        <div>Branch: {{ $invoice->branch?->name }}</div>
        <div>Issued: {{ optional($invoice->issued_at)->format('Y-m-d') }}</div>
    </div>
    <table>
        <thead>
            <tr>
                <th>Description</th>
                <th>Qty</th>
                <th>Unit Price</th>
                <th>Line Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->lines as $line)
                <tr>
                    <td>{{ $line->description }}</td>
                    <td>{{ $line->qty }}</td>
                    <td>{{ number_format((float) $line->unit_price, 2) }}</td>
                    <td>{{ number_format((float) $line->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="totals">
        <div>Subtotal: {{ number_format((float) $invoice->subtotal, 2) }}</div>
        <div>Tax: {{ number_format((float) $invoice->tax, 2) }}</div>
        <div><strong>Total: {{ number_format((float) $invoice->total, 2) }}</strong></div>
        <div>Paid: {{ number_format((float) $invoice->paid_amount, 2) }}</div>
        <div>Balance: {{ number_format((float) $invoice->balance, 2) }}</div>
    </div>
</body>
</html>
