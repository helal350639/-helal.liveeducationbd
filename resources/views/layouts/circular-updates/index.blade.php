@extends('dashboard')
@section('title', 'Circular Updates')
@section('content')
<section class="content-header">
  <h1>Recruitment Updates</h1>
  <ol class="breadcrumb"><li><a href="{{ route('circular.index') }}">Circulars</a></li><li class="active">Updates</li></ol>
</section>
<section class="content">
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  <div class="box box-primary">
    <div class="box-header with-border">
      <h3 class="box-title">{{ $circular->title }}</h3>
      <div class="box-tools"><a class="btn btn-primary btn-sm" href="{{ route('circular.updates.create', $circular->id) }}"><i class="fa fa-plus"></i> Add Update</a></div>
    </div>
    <div class="box-body table-responsive">
      <table class="table table-bordered table-striped">
        <thead><tr><th>SL</th><th>Update Type</th><th>Title</th><th>Event Date</th><th>Published Date</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($updates as $item)
          <tr>
            <td>{{ $updates->firstItem() + $loop->index }}</td>
            <td>{{ ucwords(str_replace('_', ' ', $item->update_type)) }}</td>
            <td>{{ $item->title }}</td>
            <td>{{ $item->event_date ? $item->event_date->format('d/m/Y') : '—' }}</td>
            <td>{{ $item->published_at ? $item->published_at->format('d/m/Y') : '—' }}</td>
            <td><span class="label {{ $item->status === 'Published' ? 'label-success' : 'label-warning' }}">{{ $item->status }}</span></td>
            <td>
              <a class="btn btn-warning btn-xs" href="{{ route('circular.updates.edit', [$circular->id, $item->id]) }}">Edit</a>
              <form method="POST" action="{{ route('circular.updates.destroy', [$circular->id, $item->id]) }}" style="display:inline" onsubmit="return confirm('Delete this update?')">@csrf @method('DELETE')<button class="btn btn-danger btn-xs">Delete</button></form>
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="text-center">No updates have been added to this recruitment yet.</td></tr>
        @endforelse
        </tbody>
      </table>
      {{ $updates->links() }}
    </div>
    <div class="box-footer"><a class="btn btn-default" href="{{ route('circular.show', $circular->id) }}">Back to Circular Details</a></div>
  </div>
</section>
@endsection
