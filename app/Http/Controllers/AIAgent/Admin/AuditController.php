<?php

namespace App\Http\Controllers\AIAgent\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class AuditController extends Controller
{
    public function index()
    {
        abort_unless(
            \Illuminate\Support\Facades\Schema::hasTable('ai_agent_audit'),
            503,
            'AI Agent audit table is not installed.'
        );

        $logs = DB::table('ai_agent_audit')
            ->leftJoin('users', 'users.id', '=', 'ai_agent_audit.user_id')
            ->select(
                'ai_agent_audit.id',
                'ai_agent_audit.user_id',
                'ai_agent_audit.action',
                'ai_agent_audit.target',
                'ai_agent_audit.before_value',
                'ai_agent_audit.after_value',
                'ai_agent_audit.created_at',
                'users.name as user_name'
            )
            ->orderByDesc('ai_agent_audit.id')
            ->paginate(30);

        return view('layouts.ai-agent.admin.logs', compact('logs'));
    }
}
