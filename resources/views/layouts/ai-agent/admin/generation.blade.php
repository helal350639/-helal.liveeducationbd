@extends('layouts.ai-agent.layouts.master')

@section('content')
    <h1>AI Generation Console</h1>
    <p>Admin-only execution test for configured free-tier providers. Student-facing AI endpoints are not enabled in AI-003.</p>

    <section class="panel">
        <h2>Execution controls</h2>
        <p><strong>Master switch:</strong> {{ $enabled ? 'ON' : 'OFF' }}</p>
        <p><strong>Daily cap:</strong> {{ $dailyLimit }} requests per provider (attempts included).</p>
        <p><strong>Routing:</strong> Enabled providers are tried in ascending priority. A failed provider triggers fallback to the next eligible provider.</p>
        <p><strong>Paid provider:</strong> OpenAI remains blocked until Budget & Usage controls are implemented.</p>
    </section>

    <section class="panel">
        <h2>Today's provider usage</h2>
        @if($dailyUsage->isEmpty())
            <p>No execution attempts recorded today.</p>
        @else
            <div style="overflow-x:auto"><table><thead><tr><th>Provider</th><th>Attempts</th><th>Success</th><th>Failed</th><th>Input tokens</th><th>Output tokens</th></tr></thead><tbody>
            @foreach($dailyUsage as $usage)
                <tr><td>{{ strtoupper($usage->provider_key) }}</td><td>{{ $usage->request_count }}</td><td>{{ $usage->success_count }}</td><td>{{ $usage->failure_count }}</td><td>{{ $usage->input_tokens }}</td><td>{{ $usage->output_tokens }}</td></tr>
            @endforeach
            </tbody></table></div>
        @endif
    </section>

    <section class="panel">
        <h2>Send a test prompt</h2>
        <form method="POST" action="{{ route('admin.ai-agent.generation.run') }}">
            @csrf
            <label for="prompt">Prompt</label>
            <textarea id="prompt" name="prompt" rows="7" maxlength="6000" required>{{ old('prompt') }}</textarea>
            <button type="submit">Generate with AI</button>
        </form>
        <small>Do not submit personal, student, payment, password or other confidential information. Prompt text is not stored in execution logs.</small>
    </section>

    <section class="panel">
        <h2>Recent execution activity</h2>
        @if($recentLogs->isEmpty())<p>No execution activity yet.</p>@else
            <div style="overflow-x:auto"><table><thead><tr><th>Date</th><th>Provider</th><th>Model</th><th>Status</th><th>Latency</th><th>Tokens</th></tr></thead><tbody>
            @foreach($recentLogs as $log)
                <tr><td>{{ $log->created_at }}</td><td>{{ strtoupper($log->provider_key) }}</td><td>{{ $log->model }}</td><td>{{ $log->status }}</td><td>{{ $log->latency_ms }} ms</td><td>{{ $log->input_tokens }} / {{ $log->output_tokens }}</td></tr>
            @endforeach
            </tbody></table></div>
        @endif
    </section>

    @if(session('generation_result'))
        @php($result = session('generation_result'))
        <section class="panel">
            <h2>Generation result</h2>
            <p><strong>Provider:</strong> {{ $result['provider'] }} · <strong>Model:</strong> {{ $result['model'] }}</p>
            <p><strong>Latency:</strong> {{ $result['latency_ms'] }} ms · <strong>Tokens:</strong> {{ $result['input_tokens'] }} in / {{ $result['output_tokens'] }} out</p>
            <pre class="ai-output">{{ $result['text'] }}</pre>
            <small>Request ID: {{ $result['request_id'] }}</small>
        </section>
    @endif
@endsection
