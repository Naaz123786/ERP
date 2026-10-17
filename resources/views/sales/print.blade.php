<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <title>Invoice {{ $sale->invoice_number }} – {{ $company->company_name ?? 'Successworks' }}</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 24px; color: #111827; background: #fff; }
        .invoice-card { max-width: 800px; margin: 0 auto; border: 1px solid #e5e7eb; padding: 32px; border-radius: 8px; }
        .hdr { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #4f46e5; padding-bottom: 16px; margin-bottom: 24px; }
        .comp-title { font-size: 22px; font-weight: 700; color: #4f46e5; margin: 0 0 4px 0; }
        .inv-title { font-size: 28px; font-weight: 800; color: #111827; margin: 0; text-transform: uppercase; }
        .meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 24px; font-size: 13px; }
        th { background: #f3f4f6; padding: 10px 12px; text-align: left; font-weight: 600; border-bottom: 1px solid #d1d5db; }
        td { padding: 10px 12px; border-bottom: 1px solid #e5e7eb; }
        .tot-box { width: 260px; margin-left: auto; font-size: 13px; }
        .tot-row { display: flex; justify-content: space-between; padding: 6px 0; }
        .tot-row.grand { font-size: 16px; font-weight: 700; border-top: 2px solid #111827; padding-top: 10px; color: #4f46e5; }
        @media print { .no-print { display: none; } .invoice-card { border: none; padding: 0; } }
    </style>
</head>
<body>

    <div class="no-print" style="max-width:800px;margin:0 auto 20px auto;display:flex;justify-content:space-between;align-items:center;">
        <a href="{{ route('sales-list') }}" style="text-decoration:none;color:#4f46e5;font-weight:600;font-size:14px;">← Back to Sales</a>
        <button onclick="window.print()" style="padding:8px 18px;background:#4f46e5;color:#fff;border:none;border-radius:6px;font-weight:600;cursor:pointer;">
            <i class="ph ph-printer ui-ico" aria-hidden="true"></i> Print / Download PDF
        </button>
    </div>

    <div class="invoice-card">
        <div class="hdr">
            <div>
                <h1 class="comp-title">{{ $company->company_name ?? 'Successworks' }}</h1>
                <div style="font-size:13px;color:#4b5563;">{{ $company->address ?? '' }}</div>
                @if(!empty($company->gstin))<div style="font-size:12px;color:#6b7280;">GSTIN: {{ $company->gstin }}</div>@endif
            </div>
            <div style="text-align:right;">
                <h2 class="inv-title">TAX INVOICE</h2>
                <div style="font-size:14px;font-weight:600;color:#374151;margin-top:4px;">#{{ $sale->invoice_number }}</div>
                <div style="font-size:12px;color:#6b7280;">Date: {{ \Carbon\Carbon::parse($sale->invoice_date)->format('d M Y') }}</div>
            </div>
        </div>

        <div class="meta-grid">
            <div>
                <strong style="color:#6b7280;display:block;margin-bottom:4px;">BILLED TO:</strong>
                <div style="font-size:15px;font-weight:700;">{{ $sale->party->party_name ?? 'Cash Sale' }}</div>
                @if(!empty($sale->party->phone_number))<div>Phone: {{ $sale->party->phone_number }}</div>@endif
                @if(!empty($sale->party->gstin))<div>GSTIN: {{ $sale->party->gstin }}</div>@endif
                @if(!empty($sale->party->billing_address))<div>{{ $sale->party->billing_address }}</div>@endif
            </div>
            <div style="text-align:right;">
                <strong style="color:#6b7280;display:block;margin-bottom:4px;">PAYMENT DETAILS:</strong>
                <div>Status: <span style="font-weight:600;color:{{ ($sale->paid_amount >= $sale->total_amount) ? '#059669' : '#d97706' }}">{{ ($sale->paid_amount >= $sale->total_amount) ? 'PAID' : 'PARTIAL / UNPAID' }}</span></div>
                <div>Payment Mode: {{ $sale->payment_type ?? 'Cash' }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Item Description</th>
                    <th style="text-align:right;">Qty</th>
                    <th style="text-align:right;">Rate (₹)</th>
                    <th style="text-align:right;">Tax</th>
                    <th style="text-align:right;">Amount (₹)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sale->items as $i => $it)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td style="font-weight:600;">{{ $it->item_name }}</td>
                        <td style="text-align:right;">{{ $it->quantity }}</td>
                        <td style="text-align:right;">₹{{ number_format($it->rate, 2) }}</td>
                        <td style="text-align:right;">{{ $it->gst_rate ?? 0 }}%</td>
                        <td style="text-align:right;font-weight:600;">₹{{ number_format($it->total_amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="tot-box">
            <div class="tot-row">
                <span>Subtotal:</span>
                <span>₹{{ number_format($sale->subtotal ?? $sale->total_amount, 2) }}</span>
            </div>
            <div class="tot-row">
                <span>Tax Amount:</span>
                <span>₹{{ number_format($sale->tax_amount ?? 0, 2) }}</span>
            </div>
            <div class="tot-row grand">
                <span>Grand Total:</span>
                <span>₹{{ number_format($sale->total_amount, 2) }}</span>
            </div>
        </div>

        <div style="margin-top:40px;border-top:1px solid #e5e7eb;padding-top:16px;text-align:center;font-size:12px;color:#9ca3af;">
            Thank you for your business! This is a computer-generated invoice.
        </div>
    </div>

</body>
</html>
