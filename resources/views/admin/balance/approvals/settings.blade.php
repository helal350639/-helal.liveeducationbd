@extends('layouts.app')

@section('content')
<div class="container-fluid" style="padding:24px;">
    <h2>Admin Balance Approver Settings</h2>
    <p class="text-muted">Configure active Admin and SuperAdmin approvers.</p>
    <div class="alert alert-info">
        The missing settings route is now registered. Saving approvers and enforcing
        the two-other-approver rule require the database-backed workflow implementation.
    </div>
    <a class="btn btn-secondary" href="{{ route('admin.balance.approvals.index') }}">Back to Approval</a>
</div>
@endsection
