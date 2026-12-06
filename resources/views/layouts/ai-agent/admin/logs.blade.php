@extends('layouts.ai-agent.layouts.master')

@section('content')
<h1>AI Agent Activity Logs</h1>
<p>এখানে Admin-এর Module ও Development Progress পরিবর্তনের History দেখা যাবে।</p>

<article>
    @if($logs->count())
        <div class="table-wrap">
            <table class="audit-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Admin</th>
                        <th>Action</th>
                        <th>Target</th>
                        <th>Before</th>
                        <th>After</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                        <tr>
                            <td>{{ $log->created_at }}</td>
                            <td>{{ $log->user_name ?: ('User #'.$log->user_id) }}</td>
                            <td>{{ $log->action }}</td>
                            <td>{{ $log->target }}</td>
                            <td>{{ $log->before_value }}</td>
                            <td>{{ $log->after_value }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $logs->links() }}
    @else
        <p>এখনো কোনো Admin Activity Record নেই। Module বা Progress পরিবর্তন করলে এখানে দেখা যাবে।</p>
    @endif
</article>
@endsection
