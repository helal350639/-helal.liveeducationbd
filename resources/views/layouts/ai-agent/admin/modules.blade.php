@extends('layouts.ai-agent.layouts.master')

@section('content')
<h1>Module & Service Control</h1>
<p>এখান থেকে প্রতিটি AI Module-এর configuration ON/OFF করা যাবে। Master OFF থাকলে কোনো AI module execute করা যাবে না। এই release-এ AI execution/API এখনো সংযুক্ত নয়।</p>

@unless($ready)
    <p class="notice">AI Agent database tables পাওয়া যায়নি। আগে database installer চালাও।</p>
@endunless

<article class="module-list">
    @foreach(config('ai_agent.modules') as $key => $label)
        @php
            $isOn = !empty($modules[$key]);
            $isLocked = $key === 'paid';
        @endphp

        <div class="line module-line">
            <div class="module-description">
                <strong>{{ $label }}</strong>
                <small>
                    @if($key === 'master')
                        Global master switch
                    @elseif($key === 'paid')
                        Locked until Provider Manager is implemented
                    @elseif($key === 'providers')
                        Provider configuration — runtime not connected yet
                    @else
                        Configuration only — runtime service is a later phase
                    @endif
                </small>
                <span class="state {{ $isOn ? 'state-on' : 'state-off' }}">
                    {{ $isOn ? 'CURRENT STATUS: ON' : 'CURRENT STATUS: OFF' }}
                </span>
            </div>

            <form method="POST" action="{{ route('admin.ai-agent.modules.update', $key) }}">
                @csrf
                <input type="hidden" name="enabled" value="{{ $isOn ? 0 : 1 }}">

                <button
                    type="submit"
                    class="{{ $isOn ? 'on' : 'off' }}"
                    @if(!$ready || $isLocked) disabled @endif
                    onclick="return confirm('{{ $isOn ? 'Turn OFF' : 'Turn ON' }} {{ addslashes($label) }}?')">
                    @if($isLocked)
                        LOCKED
                    @else
                        TURN {{ $isOn ? 'OFF' : 'ON' }}
                    @endif
                </button>
            </form>
        </div>
    @endforeach
</article>

<article>
    <h2>কীভাবে কাজ করবে?</h2>
    <ul>
        <li>TURN ON / TURN OFF চাপলে সেটিং Database-এ Save হবে।</li>
        <li>Refresh করলেও সর্বশেষ Status দেখা যাবে।</li>
        <li>Master OFF থাকলে অন্য Module ON থাকলেও তাদের Runtime Permission OFF থাকবে।</li>
        <li>Paid API Access এই Release-এ LOCKED; কোনো Paid API Call হবে না।</li>
    </ul>
</article>
@endsection
