@extends('dashboard')
@section('title', 'Government Institution Sources')
@section('content')
<section class="content-header"><h1>Government Institution Sources <small>Monitoring</small></h1></section>
<section class="content">
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  <div class="row">
    <div class="col-md-3"><div class="small-box bg-aqua"><div class="inner"><h3>{{ $sources->total() }}</h3><p>Configured Sources</p></div><div class="icon"><i class="fa fa-university"></i></div></div></div>
    <div class="col-md-9 text-right" style="padding-top:15px">
      <a class="btn btn-default" href="{{ route('circular.sources.items') }}"><i class="fa fa-inbox"></i> Detected Notices</a>
      <a class="btn btn-warning" href="{{ route('circular.sources.settings') }}"><i class="fa fa-cogs"></i> Automatic Publishing Settings</a>
      <a class="btn btn-primary" href="{{ route('circular.sources.create') }}"><i class="fa fa-plus"></i> Add Institution</a>
    </div>
  </div>
  <div class="box box-primary"><div class="box-header"><h3 class="box-title">Monitoring Sources</h3></div>
    <div class="box-body table-responsive">
      <table class="table table-bordered table-striped">
        <thead><tr><th>Institution</th><th>Website</th><th>Monitoring Type</th><th>Interval</th><th>Last Check</th><th>Status</th><th>Detected</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse($sources as $source)
          <tr>
            <td><strong>{{ $source->institution_name }}</strong><br><small>{{ $source->category }}</small></td>
            <td><a href="{{ $source->website_url }}" target="_blank" rel="noopener">{{ $source->website_url }}</a></td>
            <td>@if($source->parser_type === 'rss')<span class="label label-info">RSS / Atom</span>@elseif($source->parser_type === 'alljobs_cards')<span class="label label-primary">Alljobs HTML Parser</span>@elseif($source->parser_type === 'teletalk_directory')<span class="label label-success">Teletalk Directory Parser</span>@elseif($source->parser_type === 'html_table')<span class="label label-default">HTML Table Parser</span>@else{{ $source->parser_type }}@endif</td>
            <td>{{ $source->check_interval_minutes }} min</td>
            <td>{{ $source->last_checked_at ? $source->last_checked_at->format('d/m/Y h:i A') : 'Not checked' }}</td>
            <td>
              @if($source->last_status === 'Success')<span class="label label-success">Success</span>
              @elseif($source->last_status === 'Error')<span class="label label-danger" title="{{ $source->last_error }}">Error</span>
              @else<span class="label label-default">Not checked</span>@endif
              @if(!$source->is_active)<span class="label label-warning">Inactive</span>@endif
              @if($source->last_error)<div><small class="text-danger">{{ $source->last_error }}</small></div>@endif
            </td>
            <td>{{ $source->monitor_items_count }}</td>
            <td style="white-space:nowrap">
              <form method="POST" action="{{ route('circular.sources.check', $source->id) }}" style="display:inline">@csrf<button class="btn btn-info btn-xs" {{ !$source->is_active ? 'disabled' : '' }}>Check Now</button></form>
              <a class="btn btn-warning btn-xs" href="{{ route('circular.sources.edit', $source->id) }}">Edit</a>
              <form method="POST" action="{{ route('circular.sources.destroy', $source->id) }}" style="display:inline" onsubmit="return confirm('Delete this source and its detected items?')">@csrf @method('DELETE')<button class="btn btn-danger btn-xs">Delete</button></form>
            </td>
          </tr>
        @empty<tr><td colspan="8" class="text-center">No institution sources configured.</td></tr>@endforelse
        </tbody>
      </table>{{ $sources->links() }}
    </div>
  </div>
  <div class="alert alert-info"><strong>Monitoring note:</strong> RSS/Atom, configured HTML table, Teletalk directory and Alljobs notice parsers are supported. Active sources can be checked using Check Now; inactive sources must be activated first.</div>
</section>
@endsection
