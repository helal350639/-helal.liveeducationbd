@extends('student')

@section('title','Transaction History')

@section('content')
@php
    $requestHash = request()->getRequestUri();

    // Build the student's referral-income history from the verified credit ledgers.
    // Amounts are the bonus snapshots recorded when the referred package was purchased;
    // pending/uncredited rows are deliberately excluded and there is no approval action here.
    $referralIncomeRecords = collect();
    $referralStudentId = (int) auth('student')->id();
    $creditedStatuses = ['completed', 'complete', 'paid', 'credited', 'success', 'successful', 'approved'];

    $hasReferralColumns = function ($table, array $columns) {
        if (!\Illuminate\Support\Facades\Schema::hasTable($table)) return false;
        foreach ($columns as $column) {
            if (!\Illuminate\Support\Facades\Schema::hasColumn($table, $column)) return false;
        }
        return true;
    };

    // Legacy Batch / Course referral credits.
    if ($hasReferralColumns('referral_transactions', ['student_id','referred_student_id','batch_id','amount','type','status','created_at'])
        && $hasReferralColumns('students', ['id','name','reg_id','contact'])
        && $hasReferralColumns('batches', ['id','name'])) {
        $batchRows = \Illuminate\Support\Facades\DB::table('referral_transactions as rt')
            ->join('students as referred', 'referred.id', '=', 'rt.referred_student_id')
            ->leftJoin('batches as pkg', 'pkg.id', '=', 'rt.batch_id')
            ->where('rt.student_id', $referralStudentId)
            ->whereIn('rt.type', ['batch','course','batch_referral','course_referral'])
            ->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(rt.status)'), $creditedStatuses)
            ->select([
                'referred.id as referred_id', 'referred.name as student_name',
                'referred.reg_id as student_reg_id', 'referred.contact as phone',
                'pkg.name as package_name', 'rt.amount as bonus_amount', 'rt.created_at as credited_at',
            ])->get();
        foreach ($batchRows as $row) {
            $row->package_name = $row->package_name ?: 'Batch / Course';
            $referralIncomeRecords->push($row);
        }
    }

    // MCQ Study referral credits: only completed/credited package bonuses.
    if ($hasReferralColumns('lebd_mcq_referral_credits', ['buyer_id','package_id','referrer_id','referrer_bonus','status','credited_at','created_at'])
        && $hasReferralColumns('students', ['id','name','reg_id','contact'])
        && $hasReferralColumns('mcq_subscription_packages', ['id','name'])) {
        $rows = \Illuminate\Support\Facades\DB::table('lebd_mcq_referral_credits as rc')
            ->join('students as referred', 'referred.id', '=', 'rc.buyer_id')
            ->leftJoin('mcq_subscription_packages as pkg', 'pkg.id', '=', 'rc.package_id')
            ->where('rc.referrer_id', $referralStudentId)->where('rc.status', 'credited')
            ->select([
                'referred.id as referred_id', 'referred.name as student_name',
                'referred.reg_id as student_reg_id', 'referred.contact as phone',
                'pkg.name as package_name', 'rc.referrer_bonus as bonus_amount',
                \Illuminate\Support\Facades\DB::raw('COALESCE(rc.credited_at, rc.created_at) as credited_at'),
            ])->get();
        foreach ($rows as $row) { $row->package_name = $row->package_name ?: 'MCQ Study'; $referralIncomeRecords->push($row); }
    }

    // Premium Video Class referral credits.
    if ($hasReferralColumns('lebd_premium_referral_credits', ['buyer_id','package_id','referrer_id','referrer_bonus','status','credited_at','created_at'])
        && $hasReferralColumns('students', ['id','name','reg_id','contact'])
        && $hasReferralColumns('lebd_premium_class_packages', ['id','name'])) {
        $rows = \Illuminate\Support\Facades\DB::table('lebd_premium_referral_credits as rc')
            ->join('students as referred', 'referred.id', '=', 'rc.buyer_id')
            ->leftJoin('lebd_premium_class_packages as pkg', 'pkg.id', '=', 'rc.package_id')
            ->where('rc.referrer_id', $referralStudentId)->where('rc.status', 'credited')
            ->select([
                'referred.id as referred_id', 'referred.name as student_name',
                'referred.reg_id as student_reg_id', 'referred.contact as phone',
                'pkg.name as package_name', 'rc.referrer_bonus as bonus_amount',
                \Illuminate\Support\Facades\DB::raw('COALESCE(rc.credited_at, rc.created_at) as credited_at'),
            ])->get();
        foreach ($rows as $row) { $row->package_name = $row->package_name ?: 'Video Class'; $referralIncomeRecords->push($row); }
    }

    // E-Book referral credits (credited_at is set only after confirmed payment).
    if ($hasReferralColumns('lebd_ebook_referral_credits', ['student_id','package_id','referrer_id','referrer_bonus','credited_at','created_at'])
        && $hasReferralColumns('students', ['id','name','reg_id','contact'])
        && $hasReferralColumns('lebd_ebook_packages', ['id','name'])) {
        $rows = \Illuminate\Support\Facades\DB::table('lebd_ebook_referral_credits as rc')
            ->join('students as referred', 'referred.id', '=', 'rc.student_id')
            ->leftJoin('lebd_ebook_packages as pkg', 'pkg.id', '=', 'rc.package_id')
            ->where('rc.referrer_id', $referralStudentId)->whereNotNull('rc.credited_at')
            ->select([
                'referred.id as referred_id', 'referred.name as student_name',
                'referred.reg_id as student_reg_id', 'referred.contact as phone',
                'pkg.name as package_name', 'rc.referrer_bonus as bonus_amount', 'rc.credited_at',
            ])->get();
        foreach ($rows as $row) { $row->package_name = $row->package_name ?: 'E-Book'; $referralIncomeRecords->push($row); }
    }

    // Exam Section referral credits (credited_at is set after successful payment settlement).
    if ($hasReferralColumns('lebd_exam_section_referral_credits', ['student_id','package_id','referrer_id','referrer_bonus','credited_at','created_at'])
        && $hasReferralColumns('students', ['id','name','reg_id','contact'])
        && $hasReferralColumns('lebd_exam_section_packages', ['id','name'])) {
        $rows = \Illuminate\Support\Facades\DB::table('lebd_exam_section_referral_credits as rc')
            ->join('students as referred', 'referred.id', '=', 'rc.student_id')
            ->leftJoin('lebd_exam_section_packages as pkg', 'pkg.id', '=', 'rc.package_id')
            ->where('rc.referrer_id', $referralStudentId)->whereNotNull('rc.credited_at')
            ->select([
                'referred.id as referred_id', 'referred.name as student_name',
                'referred.reg_id as student_reg_id', 'referred.contact as phone',
                'pkg.name as package_name', 'rc.referrer_bonus as bonus_amount', 'rc.credited_at',
            ])->get();
        foreach ($rows as $row) { $row->package_name = $row->package_name ?: 'Exam Section'; $referralIncomeRecords->push($row); }
    }

    $referralIncomeRecords = $referralIncomeRecords->sortByDesc(function ($row) {
        return $row->credited_at ? \Illuminate\Support\Carbon::parse($row->credited_at)->timestamp : 0;
    })->values();
    $referralTotalBonus = (float) $referralIncomeRecords->sum('bonus_amount');
    $referralThisMonthBonus = (float) $referralIncomeRecords->filter(function ($row) {
        return $row->credited_at && \Illuminate\Support\Carbon::parse($row->credited_at)->isSameMonth(now('Asia/Dhaka'));
    })->sum('bonus_amount');
@endphp

<div class="lebd-history-page">
    <div class="lebd-history-hero">
        <div class="lebd-history-hero__top">
            <a href="{{ route('students.referral') }}" class="lebd-history-back" aria-label="Back to referral page">
                <i class="fa-solid fa-arrow-left"></i>
            </a>

            <div class="lebd-history-heading">
                <span class="lebd-history-heading__icon">
                    <i class="fa-solid fa-right-left"></i>
                </span>
                <div>
                    <h1>Transaction History</h1>
                    <p>View your referral income and withdrawal transaction history in one place.</p>
                </div>
            </div>
        </div>

        <div class="lebd-history-hero__art" aria-hidden="true">
            <div class="lebd-history-art-card"></div>
            <div class="lebd-history-art-circle lebd-history-art-circle--one"></div>
            <div class="lebd-history-art-circle lebd-history-art-circle--two"></div>
            <i class="fa-solid fa-wallet"></i>
        </div>
    </div>

    <div class="lebd-history-tabs" role="tablist" aria-label="Transaction history type">
        <button type="button" class="lebd-history-tab is-active"
                id="lebd-tab-referral" role="tab" aria-selected="true"
                aria-controls="lebd-panel-referral" tabindex="0"
                data-history-tab="referral">
            <i class="fa-solid fa-users-viewfinder" aria-hidden="true"></i>
            Referral Income History
        </button>
        <button type="button" class="lebd-history-tab"
                id="lebd-tab-withdraw" role="tab" aria-selected="false"
                aria-controls="lebd-panel-withdraw" tabindex="-1"
                data-history-tab="withdraw">
            <i class="fa-solid fa-wallet" aria-hidden="true"></i>
            Withdraw History
        </button>
    </div>

    <section class="lebd-history-panel" id="lebd-panel-referral" role="tabpanel" aria-labelledby="lebd-tab-referral">
        <div class="lebd-panel-header">
            <div>
                <h2>Referral Income History</h2>
                <p>Students who joined through your referral link and the bonus earned from their package.</p>
            </div>
            <span class="lebd-panel-badge">{{ $referralIncomeRecords->count() }} Record{{ $referralIncomeRecords->count() === 1 ? '' : 's' }}</span>
        </div>

        <div class="lebd-referral-note"><i class="fa-solid fa-circle-info"></i> Referral bonus is calculated automatically from the package referral bonus settings. Only successfully credited bonuses appear here.</div>

        <div class="lebd-referral-stats">
            <div class="lebd-referral-stat lebd-referral-stat--blue">
                <span class="lebd-referral-stat__icon"><i class="fa-solid fa-users"></i></span>
                <div><small>Total Referrals</small><strong>{{ $referralIncomeRecords->count() }}</strong></div>
            </div>
            <div class="lebd-referral-stat lebd-referral-stat--green">
                <span class="lebd-referral-stat__icon"><i class="fa-solid fa-coins"></i></span>
                <div><small>Total Referral Bonus</small><strong>৳ {{ number_format($referralTotalBonus, 2) }}</strong></div>
            </div>
            <div class="lebd-referral-stat lebd-referral-stat--purple">
                <span class="lebd-referral-stat__icon"><i class="fa-regular fa-calendar"></i></span>
                <div><small>This Month</small><strong>৳ {{ number_format($referralThisMonthBonus, 2) }}</strong></div>
            </div>
        </div>

        <div class="lebd-history-toolbar lebd-referral-toolbar">
            <div class="lebd-search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="lebdReferralSearch" placeholder="Search by student name, ID, phone or package..." autocomplete="off">
            </div>
        </div>

        @if($referralIncomeRecords->isNotEmpty())
            <div class="lebd-referral-desktop-wrap">
                <table class="lebd-referral-table">
                    <thead><tr>
                        <th>Student Name</th><th>Student ID</th><th>Phone No</th><th>Package Name</th><th>Referral Bonus</th><th>Date &amp; Time</th>
                    </tr></thead>
                    <tbody id="lebdReferralDesktopList">
                    @foreach($referralIncomeRecords as $record)
                        @php
                            $recordDate = $record->credited_at ? \Illuminate\Support\Carbon::parse($record->credited_at)->format('d M Y, h:i A') : '—';
                            $recordStudentId = $record->student_reg_id ?: $record->referred_id;
                            $recordSearch = strtolower(($record->student_name ?? '').' '.$recordStudentId.' '.($record->phone ?? '').' '.($record->package_name ?? ''));
                        @endphp
                        <tr class="lebd-referral-record" data-search="{{ $recordSearch }}">
                            <td><strong>{{ $record->student_name ?: 'Student' }}</strong></td>
                            <td><span class="lebd-referral-id">{{ $recordStudentId }}</span></td>
                            <td>{{ $record->phone ?: '—' }}</td>
                            <td>{{ $record->package_name ?: 'Package' }}</td>
                            <td><span class="lebd-referral-bonus">৳ {{ number_format((float) $record->bonus_amount, 2) }}</span></td>
                            <td><span class="lebd-referral-date"><i class="fa-regular fa-calendar"></i> {{ $recordDate }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="lebd-referral-mobile-list" id="lebdReferralMobileList">
                @foreach($referralIncomeRecords as $record)
                    @php
                        $recordDate = $record->credited_at ? \Illuminate\Support\Carbon::parse($record->credited_at)->format('d M Y, h:i A') : '—';
                        $recordStudentId = $record->student_reg_id ?: $record->referred_id;
                        $recordSearch = strtolower(($record->student_name ?? '').' '.$recordStudentId.' '.($record->phone ?? '').' '.($record->package_name ?? ''));
                    @endphp
                    <article class="lebd-referral-mobile-card lebd-referral-record" data-search="{{ $recordSearch }}">
                        <div class="lebd-referral-mobile-card__top">
                            <div class="lebd-referral-avatar"><i class="fa-solid fa-user"></i></div>
                            <div class="lebd-referral-mobile-card__identity">
                                <strong>{{ $record->student_name ?: 'Student' }}</strong>
                                <span>{{ $recordStudentId }}</span>
                            </div>
                            <b class="lebd-referral-bonus">৳ {{ number_format((float) $record->bonus_amount, 2) }}</b>
                        </div>
                        <div class="lebd-referral-mobile-card__details">
                            <span><i class="fa-solid fa-phone"></i> {{ $record->phone ?: '—' }}</span>
                            <span><i class="fa-solid fa-box"></i> {{ $record->package_name ?: 'Package' }}</span>
                        </div>
                        <div class="lebd-referral-mobile-card__date"><i class="fa-regular fa-calendar"></i> {{ $recordDate }}</div>
                    </article>
                @endforeach
            </div>

            <div class="lebd-empty-state lebd-empty-state--hidden" id="lebdReferralNoMatch">
                <i class="fa-solid fa-magnifying-glass"></i><h3>No matching referral records found</h3><p>Try another name, ID, phone number or package.</p>
            </div>
        @else
            <div class="lebd-empty-state">
                <i class="fa-regular fa-folder-open"></i>
                <h3>No referral income history found</h3>
                <p>Your credited referral bonuses will appear here automatically after a referred student successfully purchases a package.</p>
            </div>
        @endif
    </section>

    <section class="lebd-history-panel" id="lebd-panel-withdraw" role="tabpanel" aria-labelledby="lebd-tab-withdraw" hidden>
        <div class="lebd-panel-header lebd-panel-header--stack">
            <div>
                <h2>Withdraw History</h2>
                <p>All your withdrawal requests with payment number, transaction ID and status.</p>
            </div>
            <span class="lebd-panel-badge">{{ $withdraws->count() }} Record{{ $withdraws->count() === 1 ? '' : 's' }}</span>
        </div>

        <div class="lebd-history-toolbar">
            <div class="lebd-search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="lebdWithdrawSearch" placeholder="Search by transaction ID, account number or method..." autocomplete="off">
            </div>

            <div class="lebd-filter-box">
                <i class="fa-solid fa-filter"></i>
                <select id="lebdWithdrawStatusFilter" aria-label="Filter withdraw status">
                    <option value="all">All Status</option>
                    <option value="approved">Approved</option>
                    <option value="pending">Pending</option>
                    <option value="rejected">Rejected</option>
                </select>
            </div>
        </div>

        <div class="lebd-history-list" id="lebdWithdrawList">
            @forelse($withdraws as $withdraw)
                @php
                    $status = strtolower((string) $withdraw->status);
                    $method = ucfirst((string) $withdraw->method);
                    $paymentNumber = $withdraw->payment_number ?? $withdraw->account_number ?? '—';
                    $transactionId = $withdraw->transaction_id ?? '—';
                    $historyDateRaw = $withdraw->approved_at ?: $withdraw->created_at;
                    $historyDate = $historyDateRaw ? \Illuminate\Support\Carbon::parse($historyDateRaw)->format('d M Y, h:i A') : '—';
                    $statusLabel = ucfirst($status);
                    $methodClass = strtolower((string) $withdraw->method);
                @endphp

                <article class="lebd-history-card-item lebd-history-card-item--withdraw"
                         data-status="{{ $status }}"
                         data-search="{{ strtolower($method.' '.$paymentNumber.' '.$transactionId.' '.$statusLabel) }}">
                    <div class="lebd-history-method lebd-history-method--{{ $methodClass ?: 'default' }}">
                        <span class="lebd-history-method__icon">
                            @if(strtolower((string) $withdraw->method) === 'bkash')
                                <i class="fa-solid fa-paper-plane"></i>
                            @elseif(strtolower((string) $withdraw->method) === 'nagad')
                                <i class="fa-solid fa-sun"></i>
                            @elseif(strtolower((string) $withdraw->method) === 'rocket')
                                <i class="fa-solid fa-rocket"></i>
                            @else
                                <i class="fa-solid fa-wallet"></i>
                            @endif
                        </span>
                        <div>
                            <h3>{{ $method ?: 'Withdraw' }}</h3>
                            <p>Withdrawal request</p>
                        </div>
                    </div>

                    <div class="lebd-history-meta-grid">
                        <div class="lebd-meta-block">
                            <span class="lebd-meta-label">Payment Number</span>
                            <strong>{{ $paymentNumber }}</strong>
                        </div>

                        <div class="lebd-meta-block">
                            <span class="lebd-meta-label">Transaction ID</span>
                            <strong>{{ $transactionId }}</strong>
                        </div>

                        <div class="lebd-meta-block">
                            <span class="lebd-meta-label">Amount</span>
                            <strong class="lebd-amount-chip">৳ {{ number_format((float) $withdraw->amount, 2) }}</strong>
                        </div>

                        <div class="lebd-meta-block">
                            <span class="lebd-meta-label">Status</span>
                            <span class="lebd-status-pill lebd-status-pill--{{ $status }}">{{ $statusLabel }}</span>
                        </div>

                        <div class="lebd-meta-block">
                            <span class="lebd-meta-label">Date &amp; Time</span>
                            <strong>{{ $historyDate }}</strong>
                        </div>
                    </div>
                </article>
            @empty
                <div class="lebd-empty-state">
                    <i class="fa-regular fa-folder-open"></i>
                    <h3>No withdraw history found</h3>
                    <p>Your withdrawal requests will appear here once you create them.</p>
                </div>
            @endforelse
        </div>

        <div class="lebd-empty-state lebd-empty-state--hidden" id="lebdWithdrawNoMatch">
            <i class="fa-solid fa-magnifying-glass"></i>
            <h3>No matching withdraw history found</h3>
            <p>Try changing the search text or selected status filter.</p>
        </div>
    </section>
</div>
@endsection

@section('stylesheets')
<style>
    .lebd-history-page {
        min-height: 100vh;
        padding: 16px;
        background: linear-gradient(180deg, #f6f9ff 0%, #eef4ff 100%);
    }

    .lebd-history-hero {
        position: relative;
        overflow: hidden;
        display: flex;
        justify-content: space-between;
        gap: 18px;
        padding: 20px;
        border-radius: 28px;
        background: linear-gradient(135deg, #ffffff 0%, #eef5ff 100%);
        border: 1px solid #dce8fb;
        box-shadow: 0 12px 35px rgba(18, 52, 91, 0.08);
        margin-bottom: 18px;
    }

    .lebd-history-hero__top {
        display: flex;
        align-items: center;
        gap: 14px;
        position: relative;
        z-index: 1;
    }

    .lebd-history-back {
        width: 46px;
        height: 46px;
        flex: 0 0 46px;
        border-radius: 15px;
        background: #ffffff;
        border: 1px solid #d7e4fb;
        color: #1254bb;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        box-shadow: 0 8px 24px rgba(18, 84, 187, 0.10);
    }

    .lebd-history-heading {
        display: flex;
        gap: 14px;
        align-items: center;
    }

    .lebd-history-heading__icon {
        width: 58px;
        height: 58px;
        border-radius: 18px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #dcebff 0%, #eef4ff 100%);
        color: #0b5fe0;
        font-size: 28px;
        flex: 0 0 58px;
    }

    .lebd-history-heading h1 {
        margin: 0;
        font-size: 31px;
        line-height: 1.15;
        color: #0f2454;
        font-weight: 800;
    }

    .lebd-history-heading p {
        margin: 7px 0 0;
        color: #5c7090;
        font-size: 15px;
        line-height: 1.55;
    }

    .lebd-history-hero__art {
        min-width: 110px;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #2f7dff;
        font-size: 48px;
    }

    .lebd-history-art-card {
        position: absolute;
        width: 76px;
        height: 76px;
        border-radius: 24px;
        background: linear-gradient(135deg, #1e6fff 0%, #7caeff 100%);
        transform: rotate(12deg);
        box-shadow: 0 20px 40px rgba(30, 111, 255, 0.30);
    }

    .lebd-history-art-circle {
        position: absolute;
        border-radius: 50%;
        background: rgba(30, 111, 255, 0.12);
    }

    .lebd-history-art-circle--one {
        width: 120px;
        height: 120px;
        right: -10px;
        top: -24px;
    }

    .lebd-history-art-circle--two {
        width: 70px;
        height: 70px;
        right: 40px;
        bottom: -10px;
    }

    .lebd-history-hero__art > i {
        position: relative;
        z-index: 1;
        color: #fff;
    }

    .lebd-history-tabs {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .lebd-history-tab {
        min-width: 0;
        border: 1px solid #cfe0fb;
        background: #ffffff;
        color: #1a4c8f;
        padding: 14px 16px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        font-size: 15px;
        font-weight: 800;
        box-shadow: 0 10px 24px rgba(18, 52, 91, 0.05);
        cursor: pointer;
    }

    .lebd-history-tab.is-active {
        background: linear-gradient(135deg, #0b68e8 0%, #1254c9 100%);
        border-color: transparent;
        color: #ffffff;
    }

    .lebd-history-panel {
        background: #ffffff;
        border: 1px solid #dbe7f8;
        border-radius: 26px;
        padding: 18px;
        box-shadow: 0 14px 40px rgba(18, 52, 91, 0.06);
    }

    .lebd-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
    }

    .lebd-panel-header h2 {
        margin: 0;
        color: #12345b;
        font-size: 28px;
        line-height: 1.15;
        font-weight: 800;
    }

    .lebd-panel-header p {
        margin: 6px 0 0;
        color: #6b7f9f;
        font-size: 14px;
    }

    .lebd-panel-badge {
        white-space: nowrap;
        padding: 9px 14px;
        border-radius: 999px;
        background: #eef5ff;
        color: #1254bb;
        font-size: 13px;
        font-weight: 800;
    }

    .lebd-history-toolbar {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }

    .lebd-search-box,
    .lebd-filter-box {
        height: 48px;
        background: #f8fbff;
        border: 1px solid #d7e4f7;
        border-radius: 15px;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 0 14px;
        color: #5f7599;
    }

    .lebd-search-box {
        flex: 1 1 320px;
    }

    .lebd-filter-box {
        flex: 0 0 180px;
    }

    .lebd-search-box input,
    .lebd-filter-box select {
        width: 100%;
        border: 0;
        background: transparent;
        outline: none;
        color: #163961;
        font-size: 14px;
    }

    .lebd-filter-box select {
        appearance: none;
        cursor: pointer;
    }

    .lebd-history-list {
        display: grid;
        gap: 14px;
    }

    .lebd-history-card-item {
        border: 1px solid #e2ebf8;
        border-radius: 22px;
        padding: 16px 18px;
        background: linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
        display: flex;
        align-items: center;
        gap: 18px;
        box-shadow: 0 8px 22px rgba(18, 52, 91, 0.05);
    }

    .lebd-history-method {
        width: 180px;
        min-width: 180px;
        border-radius: 18px;
        padding: 12px 14px;
        display: flex;
        align-items: center;
        gap: 12px;
        background: #f2f7ff;
    }

    .lebd-history-method__icon {
        width: 48px;
        height: 48px;
        border-radius: 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        background: rgba(255, 255, 255, 0.75);
        flex: 0 0 48px;
    }

    .lebd-history-method h3 {
        margin: 0;
        font-size: 15px;
        font-weight: 800;
        color: #12345b;
    }

    .lebd-history-method p {
        margin: 4px 0 0;
        font-size: 12px;
        color: #6e84a3;
    }

    .lebd-history-method--bkash {
        background: linear-gradient(135deg, rgba(227, 25, 104, 0.11), rgba(255, 234, 243, 0.95));
    }
    .lebd-history-method--bkash .lebd-history-method__icon,
    .lebd-history-method--bkash h3 { color: #c21667; }

    .lebd-history-method--nagad {
        background: linear-gradient(135deg, rgba(255, 120, 40, 0.11), rgba(255, 245, 230, 0.95));
    }
    .lebd-history-method--nagad .lebd-history-method__icon,
    .lebd-history-method--nagad h3 { color: #d45f0e; }

    .lebd-history-method--rocket {
        background: linear-gradient(135deg, rgba(130, 72, 229, 0.12), rgba(241, 236, 255, 0.95));
    }
    .lebd-history-method--rocket .lebd-history-method__icon,
    .lebd-history-method--rocket h3 { color: #7442d5; }

    .lebd-history-method--income {
        background: linear-gradient(135deg, rgba(11, 104, 232, 0.10), rgba(236, 245, 255, 0.96));
    }
    .lebd-history-method--income .lebd-history-method__icon,
    .lebd-history-method--income h3 { color: #0b68e8; }

    .lebd-history-meta-grid {
        flex: 1 1 auto;
        display: grid;
        grid-template-columns: 1.2fr 1.35fr .85fr .9fr 1.05fr;
        gap: 14px;
        align-items: center;
    }

    .lebd-history-meta-grid--income {
        grid-template-columns: .9fr .8fr 1.2fr;
    }

    .lebd-meta-block {
        min-width: 0;
        position: relative;
    }

    .lebd-meta-block:not(:first-child)::before {
        content: '';
        position: absolute;
        left: -8px;
        top: 8px;
        bottom: 8px;
        width: 1px;
        background: #e6eef9;
    }

    .lebd-meta-label {
        display: block;
        margin-bottom: 7px;
        font-size: 12px;
        line-height: 1.2;
        font-weight: 700;
        color: #7388a8;
    }

    .lebd-meta-block strong {
        display: block;
        color: #163961;
        font-size: 14px;
        line-height: 1.5;
        font-weight: 800;
        word-break: break-word;
    }

    .lebd-amount-chip {
        display: inline-flex !important;
        align-items: center;
        padding: 8px 12px;
        border-radius: 14px;
        background: #e7f7e9;
        color: #0b7837 !important;
        font-size: 16px !important;
    }

    .lebd-status-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 8px 12px;
        border-radius: 999px;
        font-size: 13px;
        font-weight: 800;
        min-width: 94px;
    }

    .lebd-status-pill--approved {
        background: #dff5e4;
        color: #18813b;
    }

    .lebd-status-pill--pending {
        background: #fff2d5;
        color: #b36b00;
    }

    .lebd-status-pill--rejected {
        background: #fde0e0;
        color: #d12a2a;
    }

    .lebd-empty-state {
        padding: 34px 20px;
        text-align: center;
        border: 1px dashed #ccdcf3;
        border-radius: 20px;
        background: #f9fbff;
    }

    .lebd-empty-state i {
        font-size: 34px;
        color: #6b93db;
        margin-bottom: 12px;
    }

    .lebd-empty-state h3 {
        margin: 0 0 8px;
        color: #12345b;
        font-size: 20px;
    }

    .lebd-empty-state p {
        margin: 0;
        color: #6b7f9f;
        font-size: 14px;
    }

    .lebd-empty-state--hidden {
        display: none;
        margin-top: 14px;
    }

    .lebd-referral-note{display:flex;align-items:center;gap:9px;padding:11px 14px;margin:0 0 16px;border-radius:13px;background:#edf5ff;color:#174b91;font-size:13px;font-weight:600}
    .lebd-referral-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:18px}
    .lebd-referral-stat{display:flex;align-items:center;gap:12px;min-width:0;padding:15px 16px;border:1px solid #dfebfa;border-radius:18px;background:#f8fbff}
    .lebd-referral-stat__icon{width:44px;height:44px;flex:0 0 44px;display:flex;align-items:center;justify-content:center;border-radius:50%;font-size:19px;background:#e2efff;color:#1264d9}
    .lebd-referral-stat small{display:block;color:#647b9d;font-size:12px;font-weight:700;margin-bottom:4px}
    .lebd-referral-stat strong{display:block;color:#102f5c;font-size:22px;line-height:1.2;font-weight:900;overflow-wrap:anywhere}
    .lebd-referral-stat--green{background:#f2fcf7;border-color:#d8f2e4}.lebd-referral-stat--green .lebd-referral-stat__icon{background:#dcf8e9;color:#0c9a4b}
    .lebd-referral-stat--purple{background:#f8f6ff;border-color:#e8e0ff}.lebd-referral-stat--purple .lebd-referral-stat__icon{background:#eee8ff;color:#7544dc}
    .lebd-referral-toolbar{margin-bottom:13px}
    .lebd-referral-desktop-wrap{overflow-x:auto;border:1px solid #e1eaf7;border-radius:16px}
    .lebd-referral-table{width:100%;border-collapse:separate;border-spacing:0;min-width:850px;font-size:13px;color:#163961}
    .lebd-referral-table thead th{padding:13px 12px;text-align:left;background:#eaf2ff;color:#173b70;font-weight:800;white-space:nowrap;border-bottom:1px solid #d7e5fa}
    .lebd-referral-table tbody td{padding:13px 12px;border-bottom:1px solid #e8eef7;vertical-align:middle;white-space:nowrap}
    .lebd-referral-table tbody tr:last-child td{border-bottom:0}.lebd-referral-table tbody tr:nth-child(even){background:#fbfdff}
    .lebd-referral-id{display:inline-block;padding:5px 9px;border-radius:999px;background:#e8f1ff;color:#1459b9;font-weight:800;font-size:11px}
    .lebd-referral-bonus{display:inline-flex;align-items:center;padding:7px 10px;border-radius:11px;background:#e2f8e9;color:#087b39;font-size:14px;font-weight:900;white-space:nowrap}
    .lebd-referral-date{color:#536b8e;font-size:12px}.lebd-referral-date i{margin-right:5px;color:#3476d5}
    .lebd-referral-mobile-list{display:none}
    .lebd-referral-mobile-card{padding:13px;border:1px solid #e0eafa;border-radius:17px;background:linear-gradient(180deg,#fff,#fbfdff);box-shadow:0 5px 16px rgba(18,52,91,.045)}
    .lebd-referral-mobile-card__top{display:flex;align-items:center;gap:9px;min-width:0}
    .lebd-referral-avatar{width:37px;height:37px;flex:0 0 37px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:#e8f1ff;color:#1764d2}
    .lebd-referral-mobile-card__identity{min-width:0;flex:1}.lebd-referral-mobile-card__identity strong{display:block;color:#12345b;font-size:13px;font-weight:900;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.lebd-referral-mobile-card__identity span{display:inline-block;margin-top:3px;padding:3px 7px;border-radius:999px;background:#eaf2ff;color:#1759b8;font-size:9px;font-weight:800}
    .lebd-referral-mobile-card__details{display:grid;grid-template-columns:1fr 1fr;gap:7px;margin-top:11px;padding-top:9px;border-top:1px solid #edf1f8;color:#435d80;font-size:10px}
    .lebd-referral-mobile-card__details span{min-width:0;overflow-wrap:anywhere}.lebd-referral-mobile-card__details i{color:#5c7ba8;margin-right:4px}
    .lebd-referral-mobile-card__date{margin-top:9px;padding-top:8px;border-top:1px solid #edf1f8;color:#617896;font-size:10px}.lebd-referral-mobile-card__date i{color:#3476d5;margin-right:5px}

    @media (max-width: 1199px) {
        .lebd-history-card-item,
        .lebd-history-card-item--withdraw {
            flex-direction: column;
            align-items: stretch;
        }

        .lebd-history-method {
            width: 100%;
            min-width: 0;
        }

        .lebd-history-meta-grid,
        .lebd-history-meta-grid--income {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .lebd-history-meta-grid--income .lebd-meta-block:last-child {
            grid-column: 1 / -1;
        }
    }

    /* Mobile-only layout. Desktop styles above remain unchanged. */
    @media (max-width: 767px) {
        .lebd-referral-stats{grid-template-columns:repeat(3,minmax(0,1fr));gap:7px}
        .lebd-referral-stat{display:block;padding:10px 8px;border-radius:13px;text-align:center}
        .lebd-referral-stat__icon{width:31px;height:31px;margin:0 auto 6px;font-size:14px}
        .lebd-referral-stat small{font-size:9px;line-height:1.25;min-height:23px;margin-bottom:3px}
        .lebd-referral-stat strong{font-size:13px}
        .lebd-referral-note{font-size:10px;line-height:1.4;padding:9px 10px}
        .lebd-referral-desktop-wrap{display:none}
        .lebd-referral-mobile-list{display:grid;gap:9px}
        .lebd-referral-toolbar .lebd-search-box{height:42px}
        .lebd-history-page {
            min-height: auto;
            padding: 10px;
        }

        .lebd-history-hero {
            padding: 14px;
            border-radius: 20px;
            margin-bottom: 12px;
        }

        .lebd-history-hero__top {
            align-items: flex-start;
            gap: 10px;
        }

        .lebd-history-back {
            width: 40px;
            height: 40px;
            flex-basis: 40px;
            border-radius: 13px;
        }

        .lebd-history-heading {
            min-width: 0;
            align-items: flex-start;
            gap: 10px;
        }

        .lebd-history-heading__icon {
            width: 44px;
            height: 44px;
            flex-basis: 44px;
            border-radius: 14px;
            font-size: 21px;
        }

        .lebd-history-heading h1 {
            font-size: 21px;
            line-height: 1.2;
        }

        .lebd-history-heading p {
            margin-top: 5px;
            font-size: 12px;
            line-height: 1.45;
        }

        .lebd-history-hero__art {
            display: none;
        }

        .lebd-history-tabs {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 12px;
        }

        .lebd-history-tab {
            min-height: 48px;
            padding: 10px 8px;
            border-radius: 13px;
            gap: 6px;
            font-size: 12px;
            line-height: 1.3;
            text-align: center;
            white-space: normal;
        }

        .lebd-history-tab i {
            flex: 0 0 auto;
        }

        .lebd-history-panel {
            padding: 12px;
            border-radius: 18px;
        }

        .lebd-panel-header,
        .lebd-panel-header--stack {
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 12px;
        }

        .lebd-panel-header > div {
            min-width: 0;
        }

        .lebd-panel-header h2 {
            font-size: 18px;
            line-height: 1.25;
        }

        .lebd-panel-header p {
            font-size: 12px;
            line-height: 1.4;
        }

        .lebd-panel-badge {
            flex: 0 0 auto;
            padding: 7px 9px;
            font-size: 11px;
        }

        .lebd-history-toolbar {
            flex-direction: column;
            align-items: stretch;
            gap: 8px;
            margin-bottom: 12px;
        }

        .lebd-search-box,
        .lebd-filter-box {
            width: 100%;
            min-width: 0;
            height: 44px;
            flex: 1 1 auto;
            border-radius: 12px;
            padding: 0 11px;
        }

        .lebd-search-box input,
        .lebd-filter-box select {
            min-width: 0;
            font-size: 13px;
        }

        .lebd-history-list {
            gap: 10px;
        }

        .lebd-history-card-item {
            width: 100%;
            min-width: 0;
            padding: 12px;
            gap: 12px;
            border-radius: 17px;
        }

        /* Match the requested compact mobile receipt layout:
           method on the left, amount/status on the right,
           payment details below, and date/time across the bottom. */
        .lebd-history-card-item--withdraw {
            position: relative;
            display: block;
            width: 100%;
            min-width: 0;
            min-height: 0;
            padding: 12px;
            border-radius: 17px;
        }

        .lebd-history-card-item--withdraw .lebd-history-method {
            width: 58%;
            min-width: 0;
            min-height: 66px;
            padding: 9px 10px;
            border-radius: 13px;
            gap: 8px;
        }

        .lebd-history-card-item--withdraw .lebd-history-method__icon {
            width: 38px;
            height: 38px;
            flex-basis: 38px;
            border-radius: 11px;
            font-size: 16px;
        }

        .lebd-history-card-item--withdraw .lebd-history-method h3 {
            font-size: 13px;
        }

        .lebd-history-card-item--withdraw .lebd-history-method p {
            font-size: 10px;
        }

        .lebd-history-card-item--withdraw .lebd-history-meta-grid {
            display: grid;
            width: 100%;
            min-width: 0;
            margin-top: 9px;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) minmax(0, 1.15fr);
            gap: 0 8px;
            align-items: start;
        }

        .lebd-history-card-item--withdraw .lebd-meta-block {
            position: static;
            min-width: 0;
            padding: 8px 0;
            border-top: 1px solid #e8eef8;
        }

        /* Keep Amount and Status in the top-right area beside the method. */
        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block:nth-child(3),
        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block:nth-child(4) {
            position: absolute;
            right: 12px;
            width: 35%;
            padding: 0;
            border: 0;
            text-align: right;
        }

        /* Amount value and status badge only: hide their text labels on mobile. */
        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block:nth-child(3) .lebd-meta-label,
        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block:nth-child(4) .lebd-meta-label {
            display: none;
        }

        /* Keep amount and Approved/Pending fixed in the same right-side row
           beside the payment-method panel. */
        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block:nth-child(3) {
            top: 16px;
        }

        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block:nth-child(4) {
            top: 48px;
        }

        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block:nth-child(3) .lebd-amount-chip,
        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block:nth-child(4) .lebd-status-pill {
            display: inline-flex;
            justify-content: center;
            margin: 0;
        }

        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block:nth-child(1),
        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block:nth-child(2) {
            margin-top: 0;
            padding-top: 9px;
        }

        /* Keep payment number, transaction ID and date/time on one row. */
        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block:nth-child(1),
        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block:nth-child(2),
        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block:last-child {
            grid-column: auto;
            min-width: 0;
            padding-bottom: 0;
        }

        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block:nth-child(1) strong,
        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block:nth-child(2) strong,
        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block:last-child strong {
            display: block;
            font-size: 9px;
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block .lebd-meta-label {
            font-size: 8px;
            line-height: 1.2;
            margin-bottom: 4px;
        }

        .lebd-history-method--income {
            width: 100%;
            min-width: 0;
        }

        .lebd-history-method:not(.lebd-history-card-item--withdraw .lebd-history-method) {
            padding: 9px 10px;
            border-radius: 13px;
            gap: 10px;
        }

        .lebd-history-method__icon {
            width: 40px;
            height: 40px;
            flex-basis: 40px;
            border-radius: 12px;
            font-size: 17px;
        }

        .lebd-history-method h3 {
            font-size: 14px;
        }

        .lebd-history-method p {
            font-size: 11px;
        }

        .lebd-history-meta-grid--income {
            width: 100%;
            min-width: 0;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0 10px;
            align-items: start;
        }

        .lebd-history-meta-grid--income .lebd-meta-block {
            min-width: 0;
            padding: 9px 0;
            border-top: 1px solid #e8eef8;
        }

        .lebd-history-meta-grid--income .lebd-meta-block:nth-child(-n+2) {
            border-top: 0;
            padding-top: 0;
        }

        .lebd-history-meta-grid--income .lebd-meta-block:last-child {
            grid-column: 1 / -1;
        }

        .lebd-meta-block:not(:first-child)::before {
            display: none;
        }

        .lebd-meta-label {
            margin-bottom: 5px;
            font-size: 10px;
            line-height: 1.3;
        }

        .lebd-meta-block strong {
            font-size: 11px;
            line-height: 1.35;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .lebd-history-card-item--withdraw .lebd-meta-block:nth-child(3) strong {
            font-size: 14px;
        }

        .lebd-amount-chip {
            padding: 6px 9px;
            border-radius: 10px;
            font-size: 12px !important;
        }

        .lebd-status-pill {
            min-width: 0;
            padding: 5px 8px;
            font-size: 10px;
        }

        .lebd-empty-state {
            padding: 26px 12px;
        }

        .lebd-empty-state h3 {
            font-size: 17px;
        }

        .lebd-empty-state p {
            font-size: 12px;
            line-height: 1.45;
        }
    }

    @media (max-width: 360px) {
        .lebd-referral-stats{gap:5px}
        .lebd-referral-stat{padding:9px 5px}
        .lebd-referral-stat strong{font-size:11px}
        .lebd-referral-stat small{font-size:8px}
        .lebd-history-page {
            padding: 8px;
        }

        .lebd-history-panel {
            padding: 10px;
        }

        .lebd-history-tab {
            font-size: 11px;
            padding-left: 5px;
            padding-right: 5px;
        }

        .lebd-history-meta-grid,
        .lebd-history-meta-grid--income {
            column-gap: 8px;
        }

        .lebd-history-card-item--withdraw .lebd-history-method {
            width: 56%;
            padding-left: 8px;
            padding-right: 8px;
        }

        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block:nth-child(3),
        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block:nth-child(4) {
            right: 10px;
            width: 37%;
        }

        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block:nth-child(1) strong,
        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block:nth-child(2) strong,
        .lebd-history-card-item--withdraw .lebd-history-meta-grid > .lebd-meta-block:last-child strong {
            font-size: 8px;
        }

        .lebd-history-card-item--withdraw .lebd-meta-block strong {
            font-size: 10px;
        }

        .lebd-meta-block strong {
            font-size: 11px;
        }
    }
</style>
@endsection

@section('scripts')
<script>
(function () {
    'use strict';

    function bootHistoryTabs() {
        var buttons = Array.from(document.querySelectorAll('[data-history-tab]'));
        var panels = {
            referral: document.getElementById('lebd-panel-referral'),
            withdraw: document.getElementById('lebd-panel-withdraw')
        };

        if (buttons.length !== 2 || !panels.referral || !panels.withdraw) {
            return;
        }

        function activate(which, updateHash) {
            if (!panels[which]) return;

            buttons.forEach(function (button) {
                var chosen = button.dataset.historyTab === which;
                button.classList.toggle('is-active', chosen);
                button.setAttribute('aria-selected', chosen ? 'true' : 'false');
                button.tabIndex = chosen ? 0 : -1;
            });

            Object.keys(panels).forEach(function (key) {
                panels[key].hidden = key !== which;
            });

            if (updateHash && window.history && window.history.replaceState) {
                window.history.replaceState(null, '', '#' + (which === 'withdraw' ? 'withdraw-history' : 'referral-income-history'));
            }
        }

        buttons.forEach(function (button, index) {
            button.addEventListener('click', function () {
                activate(button.dataset.historyTab, true);
            });

            button.addEventListener('keydown', function (event) {
                if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
                event.preventDefault();
                var next = buttons[(index + (event.key === 'ArrowRight' ? 1 : buttons.length - 1)) % buttons.length];
                next.focus();
                activate(next.dataset.historyTab, true);
            });
        });

        activate(window.location.hash === '#withdraw-history' ? 'withdraw' : 'referral', false);
    }

    function bootReferralSearch() {
        var input = document.getElementById('lebdReferralSearch');
        var records = Array.from(document.querySelectorAll('.lebd-referral-record'));
        var noMatch = document.getElementById('lebdReferralNoMatch');
        if (!input || !records.length) return;
        input.addEventListener('input', function () {
            var query = (input.value || '').toLowerCase().trim();
            var visible = 0;
            records.forEach(function (record) {
                var match = !query || (record.getAttribute('data-search') || '').indexOf(query) !== -1;
                record.hidden = !match;
                if (match) visible++;
            });
            if (noMatch) noMatch.classList.toggle('lebd-empty-state--hidden', visible > 0);
        });
    }

    function bootWithdrawFilters() {
        var searchInput = document.getElementById('lebdWithdrawSearch');
        var statusFilter = document.getElementById('lebdWithdrawStatusFilter');
        var list = document.getElementById('lebdWithdrawList');
        var noMatch = document.getElementById('lebdWithdrawNoMatch');

        if (!searchInput || !statusFilter || !list) {
            return;
        }

        var cards = Array.from(list.querySelectorAll('.lebd-history-card-item--withdraw'));
        if (!cards.length) {
            return;
        }

        function applyFilters() {
            var query = (searchInput.value || '').toLowerCase().trim();
            var status = (statusFilter.value || 'all').toLowerCase();
            var visibleCount = 0;

            cards.forEach(function (card) {
                var cardSearch = (card.getAttribute('data-search') || '').toLowerCase();
                var cardStatus = (card.getAttribute('data-status') || '').toLowerCase();
                var matchesQuery = !query || cardSearch.indexOf(query) !== -1;
                var matchesStatus = status === 'all' || cardStatus === status;
                var show = matchesQuery && matchesStatus;
                card.style.display = show ? '' : 'none';
                if (show) visibleCount++;
            });

            if (noMatch) {
                noMatch.style.display = visibleCount ? 'none' : 'block';
            }
        }

        searchInput.addEventListener('input', applyFilters);
        statusFilter.addEventListener('change', applyFilters);
        applyFilters();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            bootHistoryTabs();
            bootReferralSearch();
            bootWithdrawFilters();
        });
    } else {
        bootHistoryTabs();
        bootReferralSearch();
        bootWithdrawFilters();
    }
})();
</script>
@endsection
