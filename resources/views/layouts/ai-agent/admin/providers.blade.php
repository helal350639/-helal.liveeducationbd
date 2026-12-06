@extends('layouts.ai-agent.layouts.master')

@section('content')
<h1>AI Provider & Connection Manager</h1>
<p>এখানে Provider-এর API Key নিরাপদে সংরক্ষণ, Model ও Priority নির্ধারণ এবং Connection Test করা যাবে। এই ধাপে কোনো Chat/AI Generation Request চালু করা হচ্ছে না।</p>

@if(!$ready)
    <p class="notice">Provider database table পাওয়া যায়নি। আগে 05_PROVIDER_MANAGER.sql Import করো।</p>
@endif

@if(session('ai_provider_error'))
    <p class="notice">{{ session('ai_provider_error') }}</p>
@endif

<div class="module-list">
@foreach($providers as $provider)
    @php
        $preset = config('ai_agent_providers.providers')[$provider->provider_key] ?? [];
        $locked = $provider->provider_key === 'openai';
    @endphp
    <article class="module-line" style="display:block; padding:18px; margin-bottom:14px;">
        <div class="line">
            <div class="module-description">
                <strong>{{ $provider->display_name }}</strong>
                <small>{{ !empty($preset['free_tier']) ? 'Free tier may be available; provider limits apply.' : 'Paid provider — activation locked in this release.' }}</small>
                <span class="state {{ $provider->enabled ? 'state-on' : 'state-off' }}">
                    CURRENT STATUS: {{ $provider->enabled ? 'ON' : 'OFF' }}
                </span>
            </div>
            <span class="state {{ $provider->last_test_status === 'success' ? 'state-on' : 'state-off' }}">
                {{ strtoupper($provider->last_test_status ?: 'NOT TESTED') }}
            </span>
        </div>

        <form method="POST" action="{{ route('admin.ai-agent.providers.update', $provider->provider_key) }}">
            @csrf
            <label>API Key {{ $provider->has_api_key ? '(saved — leave blank to keep current key)' : '(not added)' }}</label>
            <input type="password" name="api_key" value="" autocomplete="new-password" placeholder="{{ $provider->has_api_key ? 'Saved securely; enter only to replace' : 'Paste provider API key' }}">
            <label>Default Model</label>
            <input type="text" name="default_model" value="{{ $provider->default_model }}" required maxlength="120">
            <label>Priority (lower number = higher priority)</label>
            <input type="number" name="priority" value="{{ $provider->priority }}" min="1" max="999" required>
            <input type="hidden" name="enabled" value="0">
            <label>
                <input type="checkbox" name="enabled" value="1" {{ $provider->enabled ? 'checked' : '' }} {{ $locked ? 'disabled' : '' }}>
                Enable provider configuration
            </label>
            @if($locked)
                <small>OpenAI activation is locked until Budget & Usage controls are implemented.</small>
            @endif
            <button type="submit" {{ !$ready ? 'disabled' : '' }}>SAVE PROVIDER SETTINGS</button>
        </form>

        <form method="POST" action="{{ route('admin.ai-agent.providers.test', $provider->provider_key) }}" style="margin-top:10px;">
            @csrf
            <button type="submit" class="off" {{ !$provider->has_api_key ? 'disabled' : '' }}>TEST CONNECTION</button>
        </form>

        @if($provider->last_tested_at)
            <small>Last tested: {{ $provider->last_tested_at }} — {{ $provider->last_test_message }}</small>
        @endif
    </article>
@endforeach
</div>
@endsection
