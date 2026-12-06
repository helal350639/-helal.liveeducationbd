@extends('dashboard')
@section('title', 'Detected Government Notices')
@section('content')
<section class="content-header"><h1>Detected Government Notices <small>Admin Review Queue</small></h1></section>
<section class="content">
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
<div class="box box-primary"><div class="box-header"><a class="btn btn-default btn-sm" href="{{ route('circular.sources.index') }}">Back to Sources</a></div>
<div class="box-body table-responsive"><table class="table table-bordered table-striped">
<thead><tr><th>Institution</th><th>Detected Notice</th><th>Published</th><th>Detected</th><th>Review Status</th><th>Linked Recruitment</th><th>Official Source</th><th>Action</th></tr></thead><tbody>
@forelse($items as $item)
<tr>
<td>{{ $item->source->institution_name ?? '—' }}</td>
<td><strong>{{ $item->title }}</strong><br><small>{{ \Illuminate\Support\Str::limit(strip_tags($item->summary), 180) }}</small></td>
<td>{{ $item->published_at ? $item->published_at->format('d/m/Y h:i A') : '—' }}</td>
<td>{{ $item->checked_at ? $item->checked_at->format('d/m/Y h:i A') : '—' }}</td>
<td>
@if($item->review_status === 'Published')<span class="label label-success">Published</span>
@elseif($item->review_status === 'Rejected')<span class="label label-danger">Rejected</span>
@else<span class="label label-warning">Pending Review</span>@endif
</td>
<td>{{ $item->linkedCircular->title ?? 'Not linked' }}</td>
<td><a href="{{ $item->item_url }}" target="_blank" rel="noopener noreferrer">Open Original ↗</a></td>
<td>@if($item->review_status === 'Pending')<a class="btn btn-primary btn-xs" href="{{ route('circular.sources.review', $item->id) }}">Review & Publish</a>@elseif($item->circularUpdate)<a class="btn btn-default btn-xs" href="{{ route('circular.updates.index', $item->linked_circular_id) }}">View Update</a>@else<span class="text-muted">Reviewed</span>@endif</td>
</tr>
@empty<tr><td colspan="8" class="text-center">No notices detected yet. Run Check Now for an active institution source.</td></tr>@endforelse
</tbody></table>{{ $items->links() }}</div></div></section>
@endsection
