@extends('layouts.ai-agent.layouts.master')

@section('content')
<h1>AI Agent Overview</h1>
<p>Admin control foundation. Configuration is stored in your LEBD database; AI execution is not connected yet.</p>

@unless($ready)
    <p class="notice">Database not installed. Import the AI Agent database SQL first.</p>
@endunless

<div class="grid">
    <article>
        <small>Master configuration</small>
        <h2>{{ !empty($modules['master']) ? 'ON' : 'OFF' }}</h2>
    </article>
    <article>
        <small>External API calls</small>
        <h2>0</h2>
    </article>
    <article>
        <small>Configured modules</small>
        <h2>{{ $configuredCount }} / {{ count(config('ai_agent.modules')) }}</h2>
    </article>
    <article>
        <small>Phases marked complete</small>
        <h2>{{ $completedCount }} / {{ count(config('ai_agent.phases')) }}</h2>
    </article>
    <article>
        <small>Admin activity records</small>
        <h2>{{ $auditCount }}</h2>
        <a href="{{ route('admin.ai-agent.logs') }}">View activity logs</a>
    </article>
</div>

<article>
    <h2>Current release scope</h2>
    <p>Admin navigation, persistent module settings, progress tracking and activity audit. Provider credentials, student chat and paid AI execution are not enabled yet.</p>
</article>
@endsection
