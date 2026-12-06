@extends('dashboard')
@section('title', 'Review Detected Notice')
@section('content')
<section class="content-header"><h1>Review Detected Notice</h1></section>
<section class="content">
  <div class="box box-info">
    <div class="box-header with-border"><h3 class="box-title">{{ $item->source->institution_name ?? 'Government Institution' }}</h3></div>
    <div class="box-body">
      <p><strong>Detected Title:</strong> {{ $item->title }}</p>
      <p><strong>Detected Details:</strong> {{ $item->summary ?: 'No summary supplied by source.' }}</p>
      <p><strong>Published / Start Date:</strong> {{ $item->published_at ? $item->published_at->format('d/m/Y') : 'Not supplied' }}</p>
      <p><strong>Original Official Link:</strong> <a href="{{ $item->item_url }}" target="_blank" rel="noopener noreferrer">Open official source</a></p>
    </div>
  </div>

  <div class="box box-success">
    <div class="box-header with-border"><h3 class="box-title">Approve and Publish to Recruitment Module</h3></div>
    <form method="POST" action="{{ route('circular.sources.publish', $item->id) }}">
      @csrf
      <div class="box-body">
        <div class="form-group">
          <label>Publish Action *</label>
          <select class="form-control" name="publish_mode" id="publish_mode" required>
            <option value="existing" {{ old('publish_mode', $defaultPublishMode ?? 'existing') === 'existing' ? 'selected' : '' }}>Add update to an existing recruitment circular</option>
            <option value="new" {{ old('publish_mode', $defaultPublishMode ?? 'existing') === 'new' ? 'selected' : '' }}>Create a new recruitment circular</option>
          </select>
        </div>

        <div id="existing-circular-fields">
          <div class="form-group">
            <label>Existing Recruitment Circular *</label>
            <select class="form-control" name="circular_id" id="circular_id">
              <option value="">Select the matching recruitment circular</option>
              @foreach($circulars as $circular)
                <option value="{{ $circular->id }}" {{ old('circular_id') == $circular->id ? 'selected' : '' }}>
                  #{{ $circular->id }} — {{ $circular->title }} ({{ $circular->admit_to }})
                </option>
              @endforeach
            </select>
            @error('circular_id')<span class="text-danger">{{ $message }}</span>@enderror
          </div>
          <div class="form-group">
            <label>Update Type *</label>
            <select class="form-control" name="update_type" id="update_type">
              <option value="exam_date">Exam Date</option>
              <option value="admit_card">Admit Card / Exam Instructions</option>
              <option value="exam_result">Exam Result</option>
              <option value="viva_date">Viva Date</option>
              <option value="final_result">Final Result</option>
              <option value="correction">Correction / Reschedule</option>
              <option value="other">Other Notice</option>
            </select>
          </div>
        </div>

        <div id="new-circular-fields" style="display:none">
          <div class="alert alert-info"><strong>Admin Preview:</strong> Select the correct active Recruitment Category before publishing this new circular. New Teletalk recruitment notices are sent here for manual category selection; the system will not guess a category.</div>
          <div class="form-group">
            <label>Recruitment Category * <span class="text-danger">(Admin must select)</span></label>
            <select class="form-control" name="circular_type_id" id="circular_type_id">
              <option value="">-- Select the correct category --</option>
              @foreach($circularTypes as $type)
                <option value="{{ $type->id }}" {{ old('circular_type_id') == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
              @endforeach
            </select>
            @error('circular_type_id')<span class="text-danger">{{ $message }}</span>@enderror
          </div>
          <div class="form-group"><label>Institution Name *</label><input class="form-control" name="institution_name" id="institution_name" value="{{ old('institution_name', $institutionName ?? '') }}" placeholder="Government institution name"></div>
          <div class="form-group"><label>Position / Post Name *</label><input class="form-control" name="position" id="position" value="{{ old('position', 'See official circular') }}"></div>
          <div class="row">
            <div class="col-md-4"><div class="form-group"><label>Application Start</label><input type="date" class="form-control" name="start_at" value="{{ old('start_at') }}"></div></div>
            <div class="col-md-4"><div class="form-group"><label>Application Deadline</label><input type="date" class="form-control" name="end_at" value="{{ old('end_at') }}"></div></div>
            <div class="col-md-4"><div class="form-group"><label>Application Fee</label><input class="form-control" name="fee" value="{{ old('fee') }}"></div></div>
          </div>
        </div>

        <div class="form-group"><label>Published Title *</label><input class="form-control" name="title" maxlength="255" required value="{{ old('title', $item->title) }}"></div>
        <div class="form-group"><label>Description / Detected Details</label><textarea class="form-control" name="description" rows="4">{{ old('description', $item->summary) }}</textarea></div>
        <div class="row">
          <div class="col-md-6"><div class="form-group"><label>Event / Exam Date (if applicable)</label><input type="date" class="form-control" name="event_date" value="{{ old('event_date') }}"></div></div>
          <div class="col-md-6"><div class="form-group"><label>Notice Published Date</label><input type="date" class="form-control" name="published_at" value="{{ old('published_at', $item->published_at ? $item->published_at->format('Y-m-d') : '') }}"></div></div>
        </div>
        <div class="form-group"><label>PDF URL (optional)</label><input type="url" class="form-control" name="pdf_url" placeholder="https://" value="{{ old('pdf_url') }}"></div>
        <div class="alert alert-warning">Publishing makes the information visible on the existing recruitment section. Please verify the original government notice before approval.</div>
      </div>
      <div class="box-footer"><button class="btn btn-success" onclick="return confirm('Approve and publish this official notice?')"><i class="fa fa-check"></i> Approve & Publish</button> <a class="btn btn-default" href="{{ route('circular.sources.items') }}">Cancel</a></div>
    </form>
  </div>

  <div class="box box-danger">
    <div class="box-header"><h3 class="box-title">Reject Detected Notice</h3></div>
    <form method="POST" action="{{ route('circular.sources.reject', $item->id) }}">
      @csrf
      <div class="box-body"><label>Reason (optional)</label><textarea class="form-control" name="review_note" rows="2"></textarea></div>
      <div class="box-footer"><button class="btn btn-danger" onclick="return confirm('Reject this detected notice?')">Reject Notice</button></div>
    </form>
  </div>
</section>
@endsection
@section('scripts')
<script>
(function () {
  var mode = document.getElementById('publish_mode');
  var existing = document.getElementById('existing-circular-fields');
  var fresh = document.getElementById('new-circular-fields');
  var existingSelect = document.getElementById('circular_id');
  var typeSelect = document.getElementById('circular_type_id');
  var institution = document.getElementById('institution_name');
  var position = document.getElementById('position');
  function toggleMode() {
    var isNew = mode.value === 'new';
    existing.style.display = isNew ? 'none' : 'block';
    fresh.style.display = isNew ? 'block' : 'none';
    existingSelect.required = !isNew;
    typeSelect.required = isNew;
    institution.required = isNew;
    position.required = isNew;
  }
  mode.addEventListener('change', toggleMode);
  toggleMode();
})();
</script>
@endsection
