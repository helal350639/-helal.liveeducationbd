@extends('layouts.ai-agent.layouts.master')

@section('content')
<h1>Changelog</h1>
<article>
    <h2>v0.1.1 — Admin Control Foundation</h2>
    <ul>
        <li>Clear TURN ON / TURN OFF controls and current-state labels.</li>
        <li>Module settings saved transactionally with admin audit records.</li>
        <li>Paid API remains locked OFF.</li>
        <li>Master switch gates effective module permission.</li>
        <li>Added Admin Activity Logs page.</li>
        <li>Dashboard shows module, phase and audit counts.</li>
        <li>No external API calls are made in this release.</li>
    </ul>
</article>
<article>
    <h2>v0.1.0 — Foundation</h2>
    <p>Initial AI Agent admin layout, navigation, module settings and development tracker.</p>
</article>
@endsection
