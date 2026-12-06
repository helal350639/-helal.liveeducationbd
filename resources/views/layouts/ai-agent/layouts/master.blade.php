<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>LEBD AI Agent</title>
    <link rel="stylesheet" href="{{ asset('ai-agent/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('ai-agent/css/ai003.css') }}">
</head>
<body>
<div class="shell">
    @include('layouts.ai-agent.layouts.sidebar')
    <main>
        <header>
            <strong>LEBD / AI Agent</strong>
            <span>v0.1.1 · Admin Control Foundation</span>
        </header>

        @if(session('ai_notice'))
            <p class="notice success-notice">{{ session('ai_notice') }}</p>
        @endif

        @if($errors->any())
            <p class="notice">{{ $errors->first() }}</p>
        @endif

        @yield('content')

        <footer>LEBD AI Agent · Admin-only AI execution console</footer>
    </main>
</div>
</body>
</html>
