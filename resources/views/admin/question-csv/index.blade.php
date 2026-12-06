@extends('dashboard')
@section('title', 'Bulk Question CSV Import')
@section('content')
<section class="content-header">
    <h1>Bulk Question CSV Import</h1>
    <p>একটি CSV ফাইলে প্রতিটি Question-এর নিজস্ব Course, Department, Subject, Chapter এবং সব Filter নির্বাচন করে একসাথে Import করুন।</p>
</section>
<section class="content">
    @if($errors->any())
        <div class="alert alert-danger"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="box box-primary">
        <div class="box-header with-border"><h3 class="box-title">CSV Template &amp; Upload</h3></div>
        <div class="box-body">
            <p>
                <a class="btn btn-default" href="{{ route('admin.question-csv.template') }}"><i class="fa fa-download"></i> Download Complete CSV Template</a>
                <a class="btn btn-info" href="{{ route('question.create') }}">Manual Add Question</a>
            </p>
            <div class="alert alert-info">
                <strong>Import rules:</strong>
                <ul>
                    <li>প্রতিটি CSV row একটি Question; একই ফাইলে MCQ, Written ও Video Question রাখা যাবে।</li>
                    <li>Course ও Department আবশ্যক। একাধিক নাম দিতে <code>|</code> ব্যবহার করুন; যেমন <code>BCS|Bank Job</code>।</li>
                    <li>Filter-এর কোনো cell ফাঁকা থাকলে শুধু সেই Filter বাদ যাবে; অন্য পূরণ করা তথ্য Import হবে।</li>
                    <li>Filter_1 থেকে Filter_11 Add Question পেজের Filter-এর ক্রমানুসারে। Option-এর নাম বিদ্যমান Active Sub Filter-এর সঙ্গে হুবহু মিলতে হবে।</li>
                    <li>MCQ-এর জন্য Option A-D ও Correct Answer আবশ্যক; Written-এর জন্য Answer; Video-এর জন্য URL Type ও Video URL আবশ্যক।</li>
                    <li>কোনো Filter বা Sub Source ফাঁকা থাকলে নতুন Filter/Option তৈরি হবে না। CSV Import শুধু আগে থেকে থাকা Option যুক্ত করবে।</li>
                    <li>Optional cell ফাঁকা থাকলে Skip হবে। ভুল বা অচেনা নাম থাকলে সেই row Preview-তে Invalid দেখাবে।</li>
                    <li>সর্বোচ্চ ৫ MB এবং ৫০০ Question প্রতি Upload। Duplicate Question Import হবে না।</li>
                </ul>
            </div>
            <form method="POST" action="{{ route('admin.question-csv.preview') }}" enctype="multipart/form-data">
                @csrf
                <div class="form-group">
                    <label for="question_csv">Select CSV File</label>
                    <input type="file" name="csv" id="question_csv" accept=".csv,text/csv,text/plain" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fa fa-eye"></i> Preview &amp; Validate</button>
            </form>
        </div>
    </div>

    @if($report)
        <div class="box box-success"><div class="box-header with-border"><h3 class="box-title">Import Report</h3></div><div class="box-body">
            <p><strong>Created:</strong> {{ $report['created'] }} &nbsp; <strong>Skipped:</strong> {{ $report['skipped'] }}</p>
            @if(!empty($report['errors']))
                <div class="alert alert-warning"><strong>Rows needing attention:</strong><ul>@foreach($report['errors'] as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            <a href="{{ route('question.view') }}" class="btn btn-info">View Questions</a>
        </div></div>
    @endif

    @if($preview)
        <div class="box box-info"><div class="box-header with-border"><h3 class="box-title">CSV Preview</h3></div><div class="box-body">
            <p><strong>Total:</strong> {{ count($preview['rows']) }} &nbsp;
                <strong>Ready:</strong> <span class="text-success">{{ $preview['valid_count'] }}</span> &nbsp;
                <strong>Invalid / Duplicate:</strong> <span class="text-danger">{{ $preview['invalid_count'] }}</span></p>
            <p class="text-muted">Only valid rows will be imported. Preview expires after one hour. Existing questions and filter options will not be overwritten.</p>
            @if($preview['valid_count'] > 0)
                <form action="{{ route('admin.question-csv.import') }}" method="POST" onsubmit="return confirm('Import {{ $preview['valid_count'] }} validated questions?');">
                    @csrf
                    <input type="hidden" name="token" value="{{ $preview['token'] }}">
                    <button class="btn btn-success" type="submit"><i class="fa fa-check"></i> Confirm Import ({{ $preview['valid_count'] }})</button>
                </form>
            @endif
            <div class="table-responsive" style="margin-top:15px;max-height:650px;overflow:auto">
                <table class="table table-bordered table-striped">
                    <thead><tr><th>CSV Row</th><th>Type</th><th>Question</th><th>Course / Department</th><th>Options / Answer</th><th>Filters</th><th>Status</th></tr></thead>
                    <tbody>
                    @foreach($preview['rows'] as $row)
                        @php($d = $row['data'])
                        <tr>
                            <td>{{ $row['line'] }}</td>
                            <td>{{ $d['type'] }}</td>
                            <td style="min-width:200px">{{ $d['title'] }}</td>
                            <td style="min-width:150px">{{ $d['course_names'] }}<br>{{ $d['department_names'] }}</td>
                            <td style="min-width:180px">
                                @if($d['type'] === 'MCQ')
                                    A. {{ $d['option_a'] }}<br>B. {{ $d['option_b'] }}<br>C. {{ $d['option_c'] }}<br>D. {{ $d['option_d'] }}<br><strong>Correct: {{ $d['correct_answer'] }}</strong>
                                @elseif($d['type'] === 'Written')
                                    {{ \Illuminate\Support\Str::limit(strip_tags($d['answer']), 180) }}
                                @else
                                    {{ $d['url_type'] }}: {{ $d['video_url'] }}
                                @endif
                            </td>
                            <td style="min-width:180px">
                                @foreach($filterLabels as $i => $label)
                                    @php($v = $d['filter_' . ($i + 1)])
                                    @if($v !== '')<div><strong>{{ $label }}:</strong> {{ $v }}</div>@endif
                                @endforeach
                            </td>
                            <td>
                                @if(!$row['errors'])<span class="label label-success">Ready</span>
                                @else<span class="label label-danger">Invalid / Skipped</span><ul>@foreach($row['errors'] as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div></div>
    @endif
</section>
@endsection
