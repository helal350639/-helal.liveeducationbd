@extends('layouts.app')

@section('content')
<div class="container-fluid" style="padding:24px;">
    <h2>Admin Balance Approval</h2>
    <p class="text-muted">Review Admin Balance approval requests.</p>
    <div class="card"><div class="card-body">
        <div class="alert alert-info mb-0">
            The missing page route is now registered. The live request queue and
            approve/reject workflow will be connected after the existing database
            approval structure is confirmed.
        </div>
    </div></div>
    <a class="btn btn-primary mt-3" href="{{ route('admin.balance.approvals.settings') }}">Approval Settings</a>
</div>
@endsection
