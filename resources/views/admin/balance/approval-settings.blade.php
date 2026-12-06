@extends('dashboard')
@section('title','Admin Balance Approver Settings')
@section('content')
<section class="content-header"><h1>Admin Balance Approver Settings</h1></section>
<section class="content">
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="box box-primary">
 <div class="box-header with-border"><h3 class="box-title">৩ জন Approver নির্বাচন (শুধু SuperAdmin)</h3></div>
 <form method="POST" action="{{ route('admin.balance.approvals.settings.save') }}">@csrf
 <div class="box-body">
  <p>একজন Approver Request করলে বাকি দুইজনের Approval প্রয়োজন। Request submitter নিজের Request approve করতে পারবেন না।</p>
  @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  @foreach($users as $user)
  <div class="checkbox"><label><input type="checkbox" name="approver_ids[]" value="{{ $user->id }}" {{ in_array($user->id,$selected) ? 'checked' : '' }}> <strong>{{ $user->name }}</strong> — ID: {{ $user->id }} — {{ $user->role_name }} — {{ $user->email }}</label></div>
  @endforeach
 </div><div class="box-footer"><button class="btn btn-primary">Save 3 Approvers</button></div>
 </form>
</div>
</section>
@endsection
