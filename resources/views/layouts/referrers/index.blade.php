@extends('dashboard')
@section('title', 'View Referrers')

@section('content')
<section class="content-header">
    <h1>View Referrers <small>Referral accounts & available balance</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ url('/home') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li><a href="#">Orders</a></li>
        <li class="active">View Referrers</li>
    </ol>
</section>

<section class="content lebd-referrers-page">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="row">
        <div class="col-lg-3 col-sm-6">
            <div class="small-box bg-aqua">
                <div class="inner"><h3>{{ number_format($summary['referrers']) }}</h3><p>Total Referrers</p></div>
                <div class="icon"><i class="fa fa-users"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-sm-6">
            <div class="small-box bg-green">
                <div class="inner"><h3>{{ number_format($summary['total_referrals']) }}</h3><p>Total Referred Students</p></div>
                <div class="icon"><i class="fa fa-user-plus"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-sm-6">
            <div class="small-box bg-yellow">
                <div class="inner"><h3>৳ {{ number_format($summary['gross_balance'], 2) }}</h3><p>Gross Referral Balance</p></div>
                <div class="icon"><i class="fa fa-wallet"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-sm-6">
            <div class="small-box bg-blue">
                <div class="inner"><h3>৳ {{ number_format($summary['net_balance'], 2) }}</h3><p>Net Available Balance</p></div>
                <div class="icon"><i class="fa fa-money"></i></div>
            </div>
        </div>
    </div>

    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title">Referral Account List</h3>
            <div class="box-tools">
                <form method="GET" action="{{ route('order.referrer-order') }}" class="input-group input-group-sm" style="width:320px;max-width:100%;">
                    <input type="text" name="search" class="form-control pull-right"
                           placeholder="Search name, mobile, ID or email"
                           value="{{ $search }}">
                    <span class="input-group-btn">
                        <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Search</button>
                    </span>
                </form>
            </div>
        </div>

        <div class="box-body table-responsive">
            <div class="alert alert-info" style="margin-bottom:15px;">
                <strong>Balance calculation:</strong>
                Net Available Balance = Referral Balance − Pending Withdrawal.
                Pending withdrawal is reserved and therefore deducted from the available amount.
                This page is report-only and does not edit or delete any account or transaction.
            </div>

            <table class="table table-bordered table-striped table-hover">
                <thead>
                    <tr>
                        <th style="width:65px;">ID</th>
                        <th>Referrer Name</th>
                        <th>Mobile</th>
                        <th>Referral ID</th>
                        <th class="text-right">Total</th>
                        <th class="text-right">Referral Balance</th>
                        <th class="text-right">Pending Withdraw</th>
                        <th class="text-right">Net Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($referrers as $referrer)
                        @php
                            $grossBalance = max(0, (float) ($referrer->referral_balance ?? 0));
                            $pendingWithdraw = max(0, (float) ($referrer->pending_withdraw_amount ?? 0));
                            $netBalance = max(0, round($grossBalance - $pendingWithdraw, 2));
                        @endphp
                        <tr>
                            <td>{{ $referrer->id }}</td>
                            <td>
                                <strong>{{ $referrer->name }}</strong>
                                <div class="text-muted small">{{ $referrer->email }}</div>
                            </td>
                            <td>{{ $referrer->contact ?: '—' }}</td>
                            <td>{{ $referrer->referral_id ?: '—' }}</td>
                            <td class="text-right">{{ number_format((int) ($referrer->total_referrals ?? 0)) }}</td>
                            <td class="text-right">৳ {{ number_format($grossBalance, 2) }}</td>
                            <td class="text-right">
                                @if($pendingWithdraw > 0)
                                    <span class="text-orange">৳ {{ number_format($pendingWithdraw, 2) }}</span>
                                @else
                                    ৳ 0.00
                                @endif
                            </td>
                            <td class="text-right">
                                <strong class="{{ $netBalance < 50 ? 'text-red' : 'text-green' }}">
                                    ৳ {{ number_format($netBalance, 2) }}
                                </strong>
                                @if($netBalance < 50)
                                    <div><span class="label label-warning">Below ৳50 threshold</span></div>
                                @else
                                    <div><span class="label label-success">Withdrawal eligible</span></div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted" style="padding:25px;">
                                No referral accounts found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="5" class="text-right">Filtered Summary</th>
                        <th class="text-right">৳ {{ number_format($summary['gross_balance'], 2) }}</th>
                        <th class="text-right">৳ {{ number_format($summary['pending_withdraw'], 2) }}</th>
                        <th class="text-right">৳ {{ number_format($summary['net_balance'], 2) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="box-footer clearfix">
            <span class="text-muted">Showing {{ $referrers->firstItem() ?? 0 }}–{{ $referrers->lastItem() ?? 0 }} of {{ $referrers->total() }} referrers</span>
            <div class="pull-right">{{ $referrers->links() }}</div>
        </div>
    </div>
</section>
@endsection

@section('stylesheets')
<style>
.lebd-referrers-page .small-box{border-radius:5px;overflow:hidden}
.lebd-referrers-page .small-box h3{font-size:25px;white-space:normal;overflow-wrap:anywhere}
.lebd-referrers-page .table th{white-space:nowrap;background:#f4f7fb}
.lebd-referrers-page .table td{vertical-align:middle}
.lebd-referrers-page .text-orange{color:#d98200;font-weight:600}
@media(max-width:767px){
    .lebd-referrers-page .box-tools{float:none!important;width:100%;margin-top:12px}
    .lebd-referrers-page .box-tools form{width:100%!important}
    .lebd-referrers-page .small-box h3{font-size:21px}
}
</style>
@endsection
