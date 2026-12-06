@extends('layouts.ai-agent.layouts.master')

@section('content')
<h1>Master Development Plan</h1>
<article>
    <h2>Free-first architecture</h2>
    <p>Permission and budget checks → local tools/database → verified cache → permitted free AI → low-cost paid AI only after explicit admin approval.</p>
    <p>All external execution remains OFF until its dedicated module is implemented and tested. No arbitrary SQL or unapproved data writes.</p>
</article>
<article>
    <h2>Roadmap</h2>
    @foreach(config('ai_agent.phases') as $id => $label)
        <div class="line">{{ $id }}. {{ $label }}</div>
    @endforeach
</article>
@endsection
