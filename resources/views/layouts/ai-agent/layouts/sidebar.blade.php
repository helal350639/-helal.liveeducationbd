<aside>
    <h2>LEBD <span>AI</span></h2>
    <small>MANAGEMENT CENTER</small>

    <nav>
        @foreach([
            'index' => 'Dashboard',
            'modules' => 'Module & Service Control',
            'providers' => 'AI Providers',
            'generation' => 'AI Generation Console',
            'plan' => 'Master Plan',
            'progress' => 'Development Progress',
            'logs' => 'Activity Logs',
            'changelog' => 'Changelog',
        ] as $key => $label)
            <a class="{{ request()->routeIs('admin.ai-agent.'.$key) ? 'active' : '' }}"
               href="{{ route('admin.ai-agent.'.$key) }}">{{ $label }}</a>
        @endforeach
    </nav>

    <small>PLANNED MODULES</small>
    <p>
        Knowledge & Cache<br>
        Budget & Usage<br>
        Security & Logs<br>
        Student Services
    </p>

    <a href="{{ url('/home') }}">← Back to LEBD Admin</a>
</aside>
