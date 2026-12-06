@extends('dashboard')
@section('title', 'Automatic Publishing Settings')
@section('content')
<section class="content-header"><h1>Automatic Publishing Settings <small>LEBD Circular Monitoring</small></h1></section>
<section class="content">
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  <div class="box box-primary"><div class="box-header"><h3 class="box-title">Publishing Rules</h3></div>
    <form method="POST" action="{{ route('circular.sources.settings.update') }}">@csrf
      <div class="box-body">
        <div class="form-group"><label>Publishing Mode</label>
          <select name="mode" class="form-control" required>
            <option value="manual" {{ $settings->mode === 'manual' ? 'selected' : '' }}>Manual Review</option>
            <option value="verified" {{ $settings->mode === 'verified' ? 'selected' : '' }}>Automatic Publish — Verified notices only</option>
            <option value="all" {{ $settings->mode === 'all' ? 'selected' : '' }}>Automatic Publish — All detected notices (not recommended)</option>
          </select>
          <p class="help-block">Verified mode publishes only when required fields and source checks pass. Incomplete or uncertain notices remain Pending for Admin Review.</p>
        </div>
        <div class="checkbox"><label><input type="checkbox" name="auto_exam_admit" value="1" {{ $settings->auto_exam_admit ? 'checked' : '' }}> Automatically process Exam Date and Admit Card updates</label></div>
        <div class="checkbox"><label><input type="checkbox" name="auto_viva_result" value="1" {{ $settings->auto_viva_result ? 'checked' : '' }}> Automatically process Viva Date and Final Result updates</label></div>
        <div class="checkbox"><label><input type="checkbox" name="notify_admin" value="1" {{ $settings->notify_admin ? 'checked' : '' }}> Send email notification to Admins after automatic publishing</label></div>
        <div class="alert alert-warning"><strong>Safety:</strong> A notice that cannot be confidently matched to an existing recruitment or does not contain sufficient official details will not be auto-published.</div>
      </div>
      <div class="box-footer"><button class="btn btn-primary" type="submit">Save Settings</button> <a class="btn btn-default" href="{{ route('circular.sources.index') }}">Cancel</a></div>
    </form>
  </div>
</section>
@endsection
