@extends('dashboard')
@section('title', 'Edit Recruitment Update')
@section('content')
<section class="content-header"><h1>Edit Recruitment Update</h1><p>{{ $circular->title }}</p></section>
<section class="content"><div class="box box-primary"><form method="POST" action="{{ route('circular.updates.update', [$circular->id, $update->id]) }}">@csrf @method('PUT')
<div class="box-body">
  <div class="form-group">
    <label>Update Type</label>
    <select class="form-control" name="update_type" required>
      @php($types = ['exam_date'=>'Exam Date','admit_card'=>'Admit Card / Exam Instructions','exam_result'=>'Exam Result','viva_date'=>'Viva Date','final_result'=>'Final Result','correction'=>'Correction / Reschedule','other'=>'Other Notice'])
      @foreach($types as $key=>$label)
        <option value="{{ $key }}" {{ old('update_type', isset($update) ? $update->update_type : '') === $key ? 'selected' : '' }}>{{ $label }}</option>
      @endforeach
    </select>
    @error('update_type')<span class="text-danger">{{ $message }}</span>@enderror
  </div>
  <div class="form-group"><label>Update Title</label><input class="form-control" name="title" required maxlength="255" value="{{ old('title', isset($update) ? $update->title : '') }}">@error('title')<span class="text-danger">{{ $message }}</span>@enderror</div>
  <div class="form-group"><label>Description / Details</label><textarea class="form-control" name="description" rows="5">{{ old('description', isset($update) ? $update->description : '') }}</textarea></div>
  <div class="row">
    <div class="col-md-6"><div class="form-group"><label>Exam / Event Date</label><input type="date" class="form-control" name="event_date" value="{{ old('event_date', isset($update) && $update->event_date ? $update->event_date->format('Y-m-d') : '') }}"></div></div>
    <div class="col-md-6"><div class="form-group"><label>Notice Published Date</label><input type="date" class="form-control" name="published_at" value="{{ old('published_at', isset($update) && $update->published_at ? $update->published_at->format('Y-m-d') : '') }}"></div></div>
  </div>
  <div class="form-group"><label>Official Source URL</label><input type="url" class="form-control" name="source_url" placeholder="https://" value="{{ old('source_url', isset($update) ? $update->source_url : '') }}"></div>
  <div class="form-group"><label>PDF URL (optional)</label><input type="url" class="form-control" name="pdf_url" placeholder="https://" value="{{ old('pdf_url', isset($update) ? $update->pdf_url : '') }}"></div>
  <div class="form-group"><label>Publication Status</label><select class="form-control" name="status" required><option value="Draft" {{ old('status', isset($update) ? $update->status : 'Draft') === 'Draft' ? 'selected' : '' }}>Draft (not visible to students)</option><option value="Published" {{ old('status', isset($update) ? $update->status : '') === 'Published' ? 'selected' : '' }}>Published (visible to students)</option></select></div>
</div>\n<div class="box-footer"><button class="btn btn-primary">Update</button> <a class="btn btn-default" href="{{ route('circular.updates.index', $circular->id) }}">Cancel</a></div>
</form></div></section>
@endsection
