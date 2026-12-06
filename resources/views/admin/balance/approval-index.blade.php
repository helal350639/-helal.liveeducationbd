@extends('dashboard')

@section('title', 'Admin Balance Approvals')

@section('content')
<section class="content-header">
    <h1>Admin Balance <small>Approval Requests</small></h1>
</section>

<section class="content">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <style>
        .lebd-pending-wrap { background:#fff; border:1px solid #d8e0e8; border-top:3px solid #2586c7; border-radius:4px; }
        .lebd-pending-head { display:flex; justify-content:space-between; align-items:center; padding:12px 14px; border-bottom:1px solid #e6ebf0; }
        .lebd-pending-head .title { margin:0; color:#b42318; font-size:16px; font-weight:500; }
        .lebd-pending-table { width:100%; margin:0; table-layout:fixed; }
        .lebd-pending-table th { background:#f5f8fb; color:#24364b; font-weight:700; white-space:nowrap; }
        .lebd-pending-table th, .lebd-pending-table td { vertical-align:middle !important; padding:10px 9px !important; }
        .lebd-pending-table .c-id { width:55px; text-align:center; }
        .lebd-pending-table .c-type { width:95px; }
        .lebd-pending-table .c-request { width:125px; }
        .lebd-pending-table .c-submitter { width:175px; }
        .lebd-pending-table .c-name { width:260px; }
        .lebd-pending-table .c-status { width:160px; }
        .lebd-pending-table .c-details { width:125px; text-align:center; }
        .lebd-pending-table .approver-name { font-weight:600; color:#26384c; overflow-wrap:anywhere; }
        .lebd-pending-table .status-badge { display:inline-block; min-width:88px; text-align:center; padding:5px 9px; border-radius:3px; font-size:11px; font-weight:700; }
        .lebd-pending-table .status-pending { background:#fff1d6; color:#9a6100; border:1px solid #f3d08b; }
        .lebd-pending-table .status-approved { background:#e5f6eb; color:#168044; border:1px solid #b8e5c7; }
        .lebd-pending-table .status-rejected { background:#fde8e7; color:#b42318; border:1px solid #f3c1bd; }
        .lebd-pending-table .request-label { display:inline-block; min-width:82px; text-align:center; padding:6px 9px; border-radius:3px; font-weight:600; }
        .lebd-pending-table .request-new { background:#e8f3ff; color:#1769aa; border:1px solid #b9dcf7; }
        .lebd-pending-table .request-edit { background:#fff4df; color:#946200; border:1px solid #f2d69a; }
        .lebd-pending-table .request-delete { background:#fdeaea; color:#b52b27; border:1px solid #f3c1bf; }
        /* Clear separation for every approver row, with alternating row shading. */
        .lebd-pending-table tbody.request-group tr td {
            border:1px solid #d5dee8 !important;
            transition:background-color .15s ease;
        }
        .lebd-pending-table tbody.request-group tr:nth-child(odd) td { background:#ffffff !important; }
        .lebd-pending-table tbody.request-group tr:nth-child(even) td { background:#f0f5fa !important; }
        .lebd-pending-table tbody.request-group tr:hover td { background:#e8f1fa !important; }
        .lebd-pending-table tbody.request-group tr:first-child td { border-top:2px solid #b9c8d8 !important; }
        .lebd-pending-table tbody.request-group:first-of-type tr:first-child td { border-top:1px solid #d5dee8 !important; }
        .lebd-pending-table .request-level-cell { background:#fff !important; }
        .lebd-pending-table tbody.request-group tr:nth-child(even) .request-level-cell { background:#f0f5fa !important; }
        .lebd-pending-table tbody.request-group + tbody.request-group tr:first-child td { border-top:3px solid #aebfd0 !important; }
        @media(max-width:767px) { .lebd-pending-table { min-width:980px; } .lebd-pending-head { min-width:980px; } }
    </style>

    <div class="lebd-pending-wrap">
        <div class="lebd-pending-head">
            <h3 class="title">Pending Requests</h3>
            <a class="btn btn-sm btn-default" href="{{ route('admin.balance.approvals.settings') }}">
                <i class="fa fa-cog"></i> Approver Settings
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered lebd-pending-table">
                <thead>
                    <tr>
                        <th class="c-id">ID</th>
                        <th class="c-type">Type</th>
                        <th class="c-request">Request For</th>
                        <th class="c-submitter">Submitted By</th>
                        <th class="c-name">Approval Admin Name</th>
                        <th class="c-status">Status</th>
                        <th class="c-details">Details</th>
                    </tr>
                </thead>
                @forelse($requests as $r)
                    @php
                        $actionKey = strtolower((string) $r->action_type);
                        $actionLabels = ['create' => 'New Add', 'update' => 'Edit', 'delete' => 'Delete'];
                        $actionLabel = $actionLabels[$actionKey] ?? ucfirst($actionKey);
                        $actionClass = $actionKey === 'create' ? 'request-new' : ($actionKey === 'update' ? 'request-edit' : 'request-delete');
                        $requestVotes = $voteRows[$r->id] ?? collect();
                        // Exclude the admin who submitted this request from the approver rows.
                        $eligibleApprovers = $configuredApprovers->filter(function ($approver) use ($r) {
                            return (int) $approver->id !== (int) $r->submitted_by;
                        })->values();
                        $approverCount = $eligibleApprovers->count();
                    @endphp
                    <tbody class="request-group">
                        @forelse($eligibleApprovers as $approver)
                            @php
                                $vote = $requestVotes->firstWhere('approver_user_id', $approver->id);
                                $decision = $vote->decision ?? 'pending';
                                $statusClass = $decision === 'approve' ? 'status-approved' : ($decision === 'reject' ? 'status-rejected' : 'status-pending');
                                $statusLabel = $decision === 'approve' ? 'Approved' : ($decision === 'reject' ? 'Rejected' : 'Pending');
                            @endphp
                            <tr>
                                @if($loop->first)
                                    <td class="c-id request-level-cell" rowspan="{{ $approverCount }}">{{ $r->id }}</td>
                                    <td class="c-type request-level-cell" rowspan="{{ $approverCount }}">{{ ucfirst($r->request_type) }}</td>
                                    <td class="c-request request-level-cell" rowspan="{{ $approverCount }}"><span class="request-label {{ $actionClass }}">{{ $actionLabel }}</span></td>
                                    <td class="c-submitter request-level-cell" rowspan="{{ $approverCount }}">{{ $r->submitter_name ?? ('User #'.$r->submitted_by) }}</td>
                                @endif
                                <td class="c-name"><span class="approver-name">{{ $approver->name }}</span></td>
                                <td class="c-status"><span class="status-badge {{ $statusClass }}">{{ $statusLabel }}</span></td>
                                @if($loop->first)
                                    <td class="c-details request-level-cell" rowspan="{{ $approverCount }}"><a class="btn btn-sm btn-primary" href="{{ route('admin.balance.approvals.show', $r->id) }}">View Details</a></td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">No eligible approvers configured for this request.</td></tr>
                        @endforelse
                    </tbody>
                @empty
                    <tbody><tr><td colspan="7" class="text-center text-muted" style="padding:28px !important;">No pending approval requests.</td></tr></tbody>
                @endforelse
            </table>
        </div>
    </div>

    <div class="text-center" style="margin-top:12px;">{{ $requests->links() }}</div>
</section>
@endsection
