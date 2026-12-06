@extends('layouts.ai-agent.layouts.master')

@section('content')
<h1>Development Progress</h1>
<p>প্রতিটি Phase বাস্তবে পরীক্ষা ও Admin approval না হওয়া পর্যন্ত Completed করা উচিত নয়।</p>

@unless($ready)
    <p class="notice">AI Agent database tables পাওয়া যায়নি।</p>
@endunless

<article>
    @foreach(config('ai_agent.phases') as $id => $label)
        <div class="line">
            <strong>{{ $id }}. {{ $label }}</strong>
            <form method="POST" action="{{ route('admin.ai-agent.progress.update', $id) }}">
                @csrf
                <select name="status">
                    @foreach(['pending', 'in_progress', 'testing', 'completed', 'blocked'] as $status)
                        <option value="{{ $status }}" @selected(($progress[$id] ?? 'pending') === $status)>
                            {{ ucfirst(str_replace('_', ' ', $status)) }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" @unless($ready) disabled @endunless>Save</button>
            </form>
        </div>
    @endforeach
</article>
@endsection
