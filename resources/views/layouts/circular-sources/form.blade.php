@extends('dashboard')
@section('title', isset($source) ? 'Edit Institution Source' : 'Add Institution Source')
@section('content')
<section class="content-header"><h1>{{ isset($source) ? 'Edit' : 'Add' }} Government Institution</h1></section>
<section class="content"><div class="box box-primary">
<form method="POST" action="{{ isset($source) ? route('circular.sources.update', $source->id) : route('circular.sources.store') }}">
@csrf @if(isset($source)) @method('PUT') @endif
<div class="box-body">
  <div class="form-group"><label>Institution Name *</label><input class="form-control" name="institution_name" required maxlength="190" value="{{ old('institution_name', $source->institution_name ?? '') }}">@error('institution_name')<span class="text-danger">{{ $message }}</span>@enderror</div>
  <div class="form-group"><label>Official Website URL *</label><input type="url" class="form-control" name="website_url" required placeholder="https://example.gov.bd" value="{{ old('website_url', $source->website_url ?? '') }}">@error('website_url')<span class="text-danger">{{ $message }}</span>@enderror</div>
  <div class="form-group"><label>RSS / Atom Feed URL (required for RSS mode)</label><input type="url" class="form-control" name="feed_url" placeholder="https://example.gov.bd/feed.xml" value="{{ old('feed_url', $source->feed_url ?? '') }}">@error('feed_url')<span class="text-danger">{{ $message }}</span>@enderror<small class="text-muted">Leave blank if the institution does not publish an RSS/Atom feed.</small></div>
  <div class="form-group"><label>Monitoring Method *</label><select class="form-control" name="parser_type" id="parser_type"><option value="rss" {{ old('parser_type', $source->parser_type ?? 'rss') === 'rss' ? 'selected' : '' }}>RSS / Atom Feed</option><option value="html_table" {{ old('parser_type', $source->parser_type ?? '') === 'html_table' ? 'selected' : '' }}>Website Notice Table (XPath)</option><option value="teletalk_directory" {{ old('parser_type', $source->parser_type ?? '') === 'teletalk_directory' ? 'selected' : '' }}>Teletalk Government Job Directory</option><option value="alljobs_cards" {{ old('parser_type', $source->parser_type ?? '') === 'alljobs_cards' ? 'selected' : '' }}>Alljobs General / Exam Notices</option></select></div>
  <div class="alert alert-info"><strong>Alljobs Notices:</strong> Use the dedicated parser for Alljobs General Notices or Exam Notices pages. <br><strong>Teletalk Directory:</strong> Choose the dedicated option for the central Teletalk government jobs list. It reads institution, short name, application dates, status and application link.<br><strong>Website Table Parser:</strong> Use XPath to identify notice rows, title, official link and date. A BPSC preset is provided below.</div>
  <div class="form-group"><label>Notice Row XPath</label><input class="form-control" name="item_xpath" value="{{ old('item_xpath', $source->item_xpath ?? '//table//tr[td]') }}" placeholder="//table//tr[td]"></div>
  <div class="form-group"><label>Title XPath (relative to row)</label><input class="form-control" name="title_xpath" value="{{ old('title_xpath', $source->title_xpath ?? './td[2]') }}" placeholder="./td[2]"></div>
  <div class="form-group"><label>Official Link XPath (relative to row)</label><input class="form-control" name="link_xpath" value="{{ old('link_xpath', $source->link_xpath ?? './td[last()]//a/@href') }}" placeholder="./td[last()]//a/@href"></div>
  <div class="form-group"><label>Published Date XPath (relative to row)</label><input class="form-control" name="date_xpath" value="{{ old('date_xpath', $source->date_xpath ?? './td[6]') }}" placeholder="./td[6]"></div>
  <div class="form-group"><label>Summary XPath (optional, relative to row)</label><input class="form-control" name="summary_xpath" value="{{ old('summary_xpath', $source->summary_xpath ?? '') }}" placeholder="./td[2]"></div>
  <div class="form-group"><label>Institution Category</label><input class="form-control" name="category" maxlength="100" placeholder="Ministry / Directorate / Commission" value="{{ old('category', $source->category ?? '') }}"></div>
  <div class="form-group"><label>Check Interval (minutes)</label><input type="number" min="15" max="10080" class="form-control" name="check_interval_minutes" required value="{{ old('check_interval_minutes', $source->check_interval_minutes ?? 60) }}">@error('check_interval_minutes')<span class="text-danger">{{ $message }}</span>@enderror</div>
  <div class="checkbox"><label><input type="checkbox" name="is_active" value="1" {{ old('is_active', isset($source) ? $source->is_active : true) ? 'checked' : '' }}> Active monitoring</label></div>
</div>
<div class="box-footer"><button class="btn btn-primary">Save Institution</button> <a class="btn btn-default" href="{{ route('circular.sources.index') }}">Cancel</a></div>
</form></div></section>
@endsection
