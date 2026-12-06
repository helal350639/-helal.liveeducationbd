<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Withdraw Requests - Live Education BD</title>
    <style>
        *{box-sizing:border-box}
        body{font-family:Arial,"Noto Sans Bengali",sans-serif;color:#111;margin:0;font-size:10px}
        .toolbar{padding:12px 18px;background:#f1f4f8;display:flex;gap:10px;align-items:center}
        .toolbar button{padding:8px 14px;border:0;background:#155eaa;color:#fff;border-radius:4px;cursor:pointer}
        .sheet{padding:10mm 8mm 0}
        h1{font-size:18px;text-align:center;margin:0 0 4px}
        .subtitle{text-align:center;margin:0 0 12px;font-size:10px}
        .meta{display:flex;justify-content:space-between;margin-bottom:8px;font-size:9px}
        table{width:100%;border-collapse:collapse;table-layout:fixed}
        th,td{border:1px solid #555;padding:5px 4px;text-align:left;overflow-wrap:anywhere;vertical-align:middle}
        th{background:#e9eef4;font-weight:700;text-align:center}
        td.num{text-align:right;white-space:nowrap}
        tfoot td{font-weight:700;background:#f2f2f2}
        .signatures{display:flex;justify-content:space-between;gap:8mm;margin-top:20mm;break-inside:avoid;page-break-inside:avoid}
        .sig{width:32%;text-align:center;font-size:9px}
        .line{height:15mm;border-bottom:1px solid #222;margin:0 8mm 5px}
        .sig strong,.sig span{display:block;margin-top:2px}
        @page{size:A4 landscape;margin:9mm 8mm 38mm}
        @media print{
            .toolbar{display:none}
            .sheet{padding:0}
            thead{display:table-header-group}
            tr{break-inside:avoid;page-break-inside:avoid}
            .signatures{position:fixed;bottom:0;left:0;right:0;margin:0;background:#fff;padding-top:5mm}
            body{font-size:9px}
        }
    </style>
</head>
<body>
<div class="toolbar">
    <button onclick="window.print()">Print A4</button>
    <button onclick="window.close()">Close</button>
</div>
<div class="sheet">
    <h1>Live Education BD</h1>
    <p class="subtitle">Withdraw Requests — Payment & Approval Report</p>
    <div class="meta">
        <span>Printed: {{ now()->format('d M Y, h:i A') }}</span>
        <span>Records: {{ $withdraws->count() }}</span>
    </div>
    <table>
        <thead>
        <tr>
            <th style="width:4%">Sl No</th>
            <th style="width:13%">Student Name</th>
            <th style="width:7%">Student ID</th>
            <th style="width:11%">Student Account Number</th>
            <th style="width:8%">Payment Method</th>
            <th style="width:7%">Status</th>
            <th style="width:11%">Payment by Admin</th>
            <th style="width:10%">Payment Number</th>
            <th style="width:11%">Transaction ID</th>
            <th style="width:8%">Approval Date & Time</th>
            <th style="width:10%">Amount (৳)</th>
        </tr>
        </thead>
        <tbody>
        @forelse($withdraws as $withdraw)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $withdraw->student->name ?? 'N/A' }}</td>
                <td>{{ $withdraw->student_id }}</td>
                <td>{{ $withdraw->account_number ?: '—' }}</td>
                <td>{{ ucfirst($withdraw->method ?? '') }}</td>
                <td>{{ ucfirst($withdraw->status ?? 'Pending') }}</td>
                <td>{{ $withdraw->approved_by ?: '—' }}</td>
                <td>{{ $withdraw->payment_number ?: '—' }}</td>
                <td>{{ $withdraw->transaction_id ?: '—' }}</td>
                <td>{{ $withdraw->approved_at ? $withdraw->approved_at->format('d-m-Y h:i A') : '—' }}</td>
                <td class="num">{{ number_format((float)$withdraw->amount, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="11" style="text-align:center">No withdrawal requests found.</td></tr>
        @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="10" style="text-align:right">Total Approved Amount</td>
                <td class="num">৳ {{ number_format($totalAmount, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="signatures">
        <div class="sig"><div class="line"></div><strong>মোঃ জুয়েল মিয়া</strong><span>Founder</span><span>Live Education BD</span></div>
        <div class="sig"><div class="line"></div><strong>মোঃ মনিরুজ্জামান প্রান্ত</strong><span>Founder</span><span>Live Education BD</span></div>
        <div class="sig"><div class="line"></div><strong>মোঃ হেলাল হোসেন</strong><span>Founder</span><span>Live Education BD</span></div>
    </div>
</div>
</body>
</html>
