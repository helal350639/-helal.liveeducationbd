@extends('dashboard')

@section('title', 'Approval Request Details')

@section('content')
@php
    $payloadData = json_decode($request->payload ?? '{}', true) ?: [];
    $previousData = json_decode($request->before_data ?? 'null', true);
    $entries = isset($payloadData['entries']) && is_array($payloadData['entries'])
        ? $payloadData['entries']
        : [$payloadData];
    $typeLabels = ['invest' => 'Investment', 'income' => 'Income', 'cost' => 'Cost'];
    $typeLabel = $typeLabels[$request->request_type] ?? ucfirst((string) $request->request_type);
    $actionKey = strtolower((string) $request->action_type);
    $actionLabels = ['create' => 'New Add', 'update' => 'Edit', 'delete' => 'Delete'];
    $actionLabel = $actionLabels[$actionKey] ?? ucfirst($actionKey);
    $status = strtolower((string) $request->status);
    $statusClass = $status === 'approved' ? 'success' : ($status === 'rejected' ? 'danger' : 'warning');
    $totalAmount = collect($entries)->sum(function ($row) {
        return (float) ($row['amount'] ?? 0);
    });
    $isSubmitter = (int) $request->submitted_by === (int) Auth::id();
    $canDecide = $status === 'pending' && !$myVote && !$isSubmitter;
@endphp

<section class="content-header" style="position:relative; min-height:55px;">
    <h1>Approval Request #{{ $request->id }}</h1>
    <div class="pull-right" style="position:absolute; right:15px; top:8px; z-index:2;">
        <button type="button"
                class="btn btn-primary"
                id="approval-notification-button"
                title="Notifications"
                aria-label="Notifications"
                style="min-width:42px;">
            <i class="fa fa-bell" aria-hidden="true"></i>
            <span class="sr-only">Notifications</span>
        </button>
    </div>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.balance.approvals.index') }}">Approval Requests</a></li>
        <li class="active">Details</li>
    </ol>
</section>

<section class="content">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-file-text-o"></i> Request Summary</h3>
            <div class="box-tools pull-right">
                <span class="label label-{{ $statusClass }}">{{ strtoupper($status) }}</span>
            </div>
        </div>
        <div class="box-body">
            <div class="row">
                <div class="col-md-3 col-sm-6">
                    <div class="description-block border-right">
                        <span class="description-text">REQUEST TYPE</span>
                        <h4 class="description-header">{{ $typeLabel }}</h4>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="description-block border-right">
                        <span class="description-text">ACTION</span>
                        <h4 class="description-header">{{ $actionLabel }}</h4>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="description-block border-right">
                        <span class="description-text">TOTAL AMOUNT</span>
                        <h4 class="description-header">৳ {{ number_format($totalAmount, 2) }}</h4>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="description-block">
                        <span class="description-text">APPROVAL PROGRESS</span>
                        <h4 class="description-header">{{ (int) $request->approved_count }} / 2 required (2 eligible approvers)</h4>
                    </div>
                </div>
            </div>
            <hr>
            <div class="row">
                <div class="col-md-4"><strong>Submitted By:</strong> {{ $request->submitter_name ?? ('User #'.$request->submitted_by) }}</div>
                <div class="col-md-4"><strong>Submitted At:</strong> {{ $request->created_at ? \Carbon\Carbon::parse($request->created_at)->format('d M Y, h:i A') : '—' }}</div>
                <div class="col-md-4"><strong>Request ID:</strong> #{{ $request->id }}</div>
            </div>
        </div>
    </div>

    <div class="box box-info">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-list-alt"></i> Submitted {{ $typeLabel }} Information</h3>
        </div>
        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th style="width:55px">SL</th>
                        <th>Date / Time</th>
                        @if($request->request_type === 'cost')
                            <th>Expense Head</th>
                        @elseif($request->request_type === 'income')
                            <th>Income Head</th>
                        @elseif($request->request_type === 'invest')
                            <th>Investor</th>
                        @endif
                        <th>Description / Details</th>
                        <th class="text-right">Amount (৳)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($entries as $index => $row)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>
                                @php
                                    $dateValue = $row['entry_at'] ?? $row['entry_date'] ?? null;
                                @endphp
                                {{ $dateValue ? \Carbon\Carbon::parse($dateValue)->format($request->request_type === 'invest' ? 'd M Y' : 'd M Y, h:i A') : '—' }}
                            </td>
                            @if($request->request_type === 'cost')
                                <td>{{ $row['expense_head'] ?? '—' }}</td>
                            @elseif($request->request_type === 'income')
                                <td>{{ $row['income_head'] ?? '—' }}</td>
                            @elseif($request->request_type === 'invest')
                                <td>{{ $row['investor_name'] ?? '—' }}</td>
                            @endif
                            <td>
                                {{ $row['other_description'] ?? $row['details'] ?? '—' }}
                            </td>
                            <td class="text-right"><strong>{{ number_format((float) ($row['amount'] ?? 0), 2) }}</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">No submitted details found.</td></tr>
                    @endforelse
                </tbody>
                @if(count($entries) > 0)
                    <tfoot>
                        <tr>
                            <th colspan="{{ $request->request_type === 'invest' ? 4 : 4 }}" class="text-right">Total</th>
                            <th class="text-right">৳ {{ number_format($totalAmount, 2) }}</th>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    @if(is_array($previousData) && count($previousData))
        <div class="box box-default">
            <div class="box-header with-border"><h3 class="box-title">Previous Information (Before Update)</h3></div>
            <div class="box-body table-responsive">
                <table class="table table-bordered">
                    @foreach($previousData as $key => $value)
                        <tr>
                            <th style="width:25%">{{ ucwords(str_replace('_', ' ', $key)) }}</th>
                            <td>{{ is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : ($value ?? '—') }}</td>
                        </tr>
                    @endforeach
                </table>
            </div>
        </div>
    @endif

    <div class="box box-info">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-users"></i> নির্ধারিত ২ জন Approval Admin-এর অবস্থা</h3>
        </div>
        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped">
                <thead><tr><th>ক্রম</th><th>Approval Admin Name</th><th>Status</th><th>Decision Time</th><th>Note</th></tr></thead>
                <tbody>
                @forelse($approvers as $index => $approver)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td><strong>{{ $approver->name }}</strong></td>
                        <td>
                            @if($approver->decision === 'approve')
                                <span class="label label-success">Approved</span>
                            @elseif($approver->decision === 'reject')
                                <span class="label label-danger">Rejected</span>
                            @else
                                <span class="label label-warning">Pending</span>
                            @endif
                        </td>
                        <td>{{ $approver->decided_at ? \Carbon\Carbon::parse($approver->decided_at)->format('d M Y, h:i A') : '—' }}</td>
                        <td>{{ $approver->note ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-danger">এই Request-এর জন্য কোনো Eligible Approval Admin পাওয়া যায়নি। SuperAdmin-এর Approver Settings যাচাই করুন।</td></tr>
                @endforelse
                </tbody>
            </table>
            <p class="text-muted">Request Submit করা Admin বাদে বাকি ২ জন Approval Admin-এর Approval হলে Request কার্যকর হবে। যেকোনো একজন Reject করলে Request বাতিল হবে।</p>
        </div>
    </div>

    <div class="box box-success">
        <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-history"></i> Approval History</h3></div>
        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped">
                <thead><tr><th>SL</th><th>Approver</th><th>Decision</th><th>Note</th><th>Date &amp; Time</th></tr></thead>
                <tbody>
                    @forelse($votes as $index => $vote)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $vote->approver_name ?? ('User #'.$vote->approver_user_id) }}</td>
                            <td>
                                @if($vote->decision === 'approve')
                                    <span class="label label-success">Approved</span>
                                @else
                                    <span class="label label-danger">Rejected</span>
                                @endif
                            </td>
                            <td>{{ $vote->note ?: '—' }}</td>
                            <td>{{ $vote->created_at ? \Carbon\Carbon::parse($vote->created_at)->format('d M Y, h:i A') : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">No approval decision has been recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="box box-primary">
        <div class="box-header with-border"><h3 class="box-title">Review Decision</h3></div>
        <div class="box-body">
            @if($canDecide)
                <form method="POST" action="{{ route('admin.balance.approvals.decide', $request->id) }}">
                    @csrf
                    <div class="form-group">
                        <label for="approval-note">Note (optional)</label>
                        <textarea id="approval-note" name="note" class="form-control" rows="3" maxlength="1000" placeholder="Write a note for this decision..."></textarea>
                    </div>
                    <button type="submit" name="decision" value="approve" class="btn btn-success" onclick="return confirm('Approve this request?')">
                        <i class="fa fa-check"></i> Approve
                    </button>
                    <button type="submit" name="decision" value="reject" class="btn btn-danger" onclick="return confirm('Reject this request?')">
                        <i class="fa fa-times"></i> Reject
                    </button>
                </form>
            @elseif($isSubmitter && $status === 'pending')
                <div class="alert alert-warning">
                    <i class="fa fa-info-circle"></i>
                    এই Request আপনি Submit করেছেন। নিরাপত্তার জন্য নিজের Request নিজে Approve/Reject করতে পারবেন না। এই Request-এর Approval কেবল বাকি ২ জন Approval Admin দিতে পারবেন।
                </div>
            @elseif($myVote)
                <div class="alert alert-info">আপনি ইতোমধ্যে এই Request-এ <strong>{{ $myVote }}</strong> সিদ্ধান্ত দিয়েছেন।</div>
            @elseif($status !== 'pending')
                <div class="alert alert-info">এই Request-এর চূড়ান্ত Status: <strong>{{ strtoupper($status) }}</strong></div>
            @else
                <div class="alert alert-warning">আপনার Account এই Request-এর অনুমোদিত Approver নয় অথবা আপনি সিদ্ধান্ত দেওয়ার যোগ্য নন।</div>
            @endif
            <a href="{{ route('admin.balance.approvals.index') }}" class="btn btn-default">
                <i class="fa fa-arrow-left"></i> Back to Approval Requests
            </a>
        </div>
    </div>
</section>
@endsection
