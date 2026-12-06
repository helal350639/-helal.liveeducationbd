@extends('dashboard')

@section('content')
<div class="container-fluid lebd-withdraw-admin">
    <div class="d-flex align-items-center justify-content-between flex-wrap mb-3">
        <div>
            <h2 class="mb-1">Withdraw Requests</h2>
            <p class="text-muted mb-0">Filter, review, record payment details and print withdrawal reports.</p>
        </div>
        <button type="button" class="btn btn-primary lebd-print-btn" onclick="window.print()">
            <i class="fa fa-print"></i> Print Report
        </button>
    </div>

    @if(session('success')) <div class="alert alert-success no-print">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger no-print">{{ session('error') }}</div> @endif
    @if($errors->any())
        <div class="alert alert-danger no-print">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif

    <div class="card shadow-sm mb-3 no-print"><div class="card-body">
        <form method="GET" action="{{ route('admin.withdraw.index') }}" class="row align-items-end">
            <div class="col-lg-2 col-md-4 col-sm-6 mb-2"><label for="filter-month">Month</label>
                <select name="month" id="filter-month" class="form-control">
                    <option value="">All Months</option>
                    @foreach($months as $number => $monthName)
                        <option value="{{ $number }}" {{ (string)($filters['month'] ?? '') === (string)$number ? 'selected' : '' }}>{{ $monthName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6 mb-2"><label for="filter-year">Year</label>
                <select name="year" id="filter-year" class="form-control"><option value="">All Years</option>
                    @foreach($years as $year)<option value="{{ $year }}" {{ (string)($filters['year'] ?? '') === (string)$year ? 'selected' : '' }}>{{ $year }}</option>@endforeach
                </select>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6 mb-2"><label for="filter-status">Status</label>
                <select name="status" id="filter-status" class="form-control">
                    <option value="">All Status</option>
                    @foreach(['pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected'] as $key=>$label)
                        <option value="{{ $key }}" {{ ($filters['status'] ?? '') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6 mb-2"><label for="filter-method">Payment Method</label>
                <select name="method" id="filter-method" class="form-control">
                    <option value="">All Methods</option>
                    @foreach(['bkash'=>'Bkash','rocket'=>'Rocket','nagad'=>'Nagad'] as $key=>$label)
                        <option value="{{ $key }}" {{ ($filters['method'] ?? '') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-2 col-md-5 col-sm-8 mb-2"><label for="filter-search">Search</label>
                <input type="text" name="search" id="filter-search" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="Student / mobile / number">
            </div>
            <div class="col-lg-2 col-md-3 col-sm-4 mb-2 d-flex">
                <button type="submit" class="btn btn-primary mr-2">Filter</button>
                <a href="{{ route('admin.withdraw.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div></div>

    <div class="row mb-3 no-print">
        <div class="col-lg-3 col-sm-6 mb-2"><div class="card lebd-stat-card"><div class="card-body"><small>Total Requests</small><h3>{{ number_format($summary['requests']) }}</h3></div></div></div>
        <div class="col-lg-3 col-sm-6 mb-2"><div class="card lebd-stat-card pending"><div class="card-body"><small>Pending</small><h3>{{ number_format($summary['pending']) }}</h3></div></div></div>
        <div class="col-lg-3 col-sm-6 mb-2"><div class="card lebd-stat-card approved"><div class="card-body"><small>Approved</small><h3>{{ number_format($summary['approved']) }}</h3></div></div></div>
        <div class="col-lg-3 col-sm-6 mb-2"><div class="card lebd-stat-card amount"><div class="card-body"><small>Approved Amount</small><h3>৳ {{ number_format($summary['total_amount'], 2) }}</h3></div></div></div>
    </div>

    <div class="card shadow-sm lebd-report-card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap"><strong>Withdrawal Report</strong>
            <span class="text-muted small">Showing {{ $withdraws->firstItem() ?? 0 }}–{{ $withdraws->lastItem() ?? 0 }} of {{ $withdraws->total() }}</span>
        </div>
        <div class="card-body p-0"><div class="table-responsive">
            <table class="table table-bordered table-striped mb-0 lebd-withdraw-table">
                <thead><tr>
                    <th>#</th><th>Student</th><th>Student ID</th><th>Amount</th><th>Method</th>
                    <th>Student Account Number</th><th>Payment Number</th><th>Transaction ID</th><th>Status</th><th>Approved By / Date</th><th class="no-print">Action</th>
                </tr></thead>
                <tbody>
                @forelse($withdraws as $withdraw)
                    @php
                        $status = strtolower(trim((string)($withdraw->status ?? 'pending')));
                        $method = strtolower(trim((string)($withdraw->method ?? '')));
                        $approvedAt = $withdraw->approved_at ?? null;
                    @endphp
                    <tr>
                        <td>{{ $withdraws->firstItem() + $loop->index }}</td>
                        <td><strong>{{ $withdraw->student->name ?? 'N/A' }}</strong><small class="d-block text-muted">{{ $withdraw->student->email ?? '' }}</small></td>
                        <td>{{ $withdraw->student_id }}</td>
                        <td class="text-nowrap">৳ {{ number_format((float)$withdraw->amount, 2) }}</td>
                        <td>
                            @if(in_array($method, ['bkash','rocket','nagad']))<span class="method-pill {{ $method }}">{{ ucfirst($method) }}</span>
                            @else {{ ucfirst($withdraw->method ?? '—') }} @endif
                        </td>
                        <td>{{ $withdraw->account_number ?: '—' }}</td>
                        <td>{{ $withdraw->payment_number ?: '—' }}</td>
                        <td class="transaction-id">{{ $withdraw->transaction_id ?: '—' }}</td>
                        <td>
                            @if($status === 'pending')<span class="badge badge-warning">Pending</span>
                            @elseif($status === 'approved')<span class="badge badge-success">Approved</span>
                            @else <span class="badge badge-danger">Rejected</span>@endif
                        </td>
                        <td>
                            @if($status === 'approved')
                                <strong>{{ $withdraw->approved_by ?: '—' }}</strong>
                                <small class="d-block text-muted">{{ $approvedAt ? \Illuminate\Support\Carbon::parse($approvedAt)->format('d M Y, h:i A') : '—' }}</small>
                            @else — @endif
                        </td>
                        <td class="no-print action-cell">
                            @if($status === 'pending')
                                <form method="POST" action="{{ route('admin.withdraw.approve', $withdraw->id) }}" class="withdraw-payment-form">
                                    @csrf
                                    <input type="text" name="payment_number" class="form-control form-control-sm mb-1" value="{{ old('payment_number') }}" placeholder="Payment number" maxlength="50" required>
                                    <input type="text" name="transaction_id" class="form-control form-control-sm mb-1" value="{{ old('transaction_id') }}" placeholder="Transaction ID" maxlength="100" required>
                                    <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Approve this withdrawal after verifying payment details?')">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('admin.withdraw.reject', $withdraw->id) }}" class="mt-1">@csrf
                                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Reject this withdrawal request?')">Reject</button>
                                </form>
                            @elseif($status === 'approved')
                                <form method="POST" action="{{ route('admin.withdraw.update-payment-details', $withdraw->id) }}" class="withdraw-payment-form">
                                    @csrf
                                    <input type="text" name="payment_number" class="form-control form-control-sm mb-1" value="{{ $withdraw->payment_number }}" placeholder="Payment number" maxlength="50" required>
                                    <input type="text" name="transaction_id" class="form-control form-control-sm mb-1" value="{{ $withdraw->transaction_id }}" placeholder="Transaction ID" maxlength="100" required>
                                    <button type="submit" class="btn btn-outline-primary btn-sm">Save / Update</button>
                                </form>
                            @else <span class="text-muted">Completed</span> @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="text-center text-muted py-4">No withdrawal requests found for the selected filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div></div>
        <div class="card-footer no-print">{{ $withdraws->links() }}</div>
    </div>

    <div class="print-signatures">
        <div class="signature"><div class="signature-line"></div><strong>মোঃ জুয়েল মিয়া</strong><span>Founder</span><span>Live Education BD</span></div>
        <div class="signature"><div class="signature-line"></div><strong>মোঃ মনিরুজ্জামান প্রান্ত</strong><span>Founder</span><span>Live Education BD</span></div>
        <div class="signature"><div class="signature-line"></div><strong>মোঃ হেলাল হোসেন</strong><span>Founder</span><span>Live Education BD</span></div>
    </div>
</div>
@endsection

@section('stylesheets')
<style>
.lebd-withdraw-admin{padding-top:22px;padding-bottom:30px}.lebd-withdraw-admin h2{font-weight:600;color:#172b4d}
.lebd-stat-card{border:0;border-left:4px solid #2476c7;box-shadow:0 2px 10px rgba(20,40,70,.07)}.lebd-stat-card.pending{border-left-color:#e3aa22}.lebd-stat-card.approved{border-left-color:#25a56a}.lebd-stat-card.amount{border-left-color:#6957c8}
.lebd-stat-card small{color:#68778b;font-weight:600}.lebd-stat-card h3{margin:7px 0 0;font-size:25px;font-weight:700;color:#1d3557}.lebd-report-card{border:1px solid #dce3eb;border-radius:8px;overflow:hidden}.lebd-report-card .card-header{background:#f8fafc;padding:14px 18px}
.lebd-withdraw-table{min-width:1450px;font-size:13px}.lebd-withdraw-table thead th{background:#edf3f9;color:#24364b;white-space:nowrap;vertical-align:middle}.lebd-withdraw-table td{vertical-align:middle}.method-pill{display:inline-block;padding:4px 9px;border-radius:14px;font-weight:600;font-size:12px}.method-pill.bkash{background:#ffe8f1;color:#b21d58}.method-pill.rocket{background:#f0eaff;color:#6535a8}.method-pill.nagad{background:#e7f7ed;color:#187342}
.withdraw-payment-form{min-width:190px}.withdraw-payment-form input{min-width:180px}.transaction-id{min-width:150px;overflow-wrap:anywhere}.action-cell{min-width:210px}.print-signatures{display:none}
@media(max-width:767px){.lebd-withdraw-admin{padding-left:8px;padding-right:8px}.lebd-withdraw-admin .lebd-print-btn{margin-top:12px}.lebd-stat-card h3{font-size:21px}}
@media print{@page{size:A4 landscape;margin:12mm 10mm 43mm}html,body{background:#fff!important;color:#000!important;font-size:9px!important}body{-webkit-print-color-adjust:exact;print-color-adjust:exact}.no-print,.navbar,.sidebar,.main-sidebar,.main-header,.content-header,footer,.footer{display:none!important}.container,.container-fluid,.lebd-withdraw-admin{width:100%!important;max-width:none!important;margin:0!important;padding:0!important}.lebd-withdraw-admin h2{font-size:18px!important;margin:0 0 8px!important}.lebd-report-card{border:0!important;box-shadow:none!important}.lebd-report-card .card-header{padding:4px 0 8px!important;background:#fff!important}.lebd-withdraw-table{min-width:0!important;width:100%!important;font-size:8px!important;border-collapse:collapse!important}.lebd-withdraw-table th,.lebd-withdraw-table td{padding:4px 3px!important;border:1px solid #777!important;vertical-align:middle!important}.lebd-withdraw-table thead{display:table-header-group}.lebd-withdraw-table tr{break-inside:avoid;page-break-inside:avoid}.print-signatures{display:flex!important;position:fixed;left:0;right:0;bottom:-34mm;background:#fff;padding-top:5mm;justify-content:space-between;gap:8mm;page-break-inside:avoid}.signature{width:33.333%;text-align:center;display:flex;flex-direction:column;align-items:center;gap:2px;font-size:9px}.signature-line{width:75%;height:12mm;border-bottom:1px solid #222;margin-bottom:2mm}.signature strong{font-size:10px}}
</style>
@endsection
