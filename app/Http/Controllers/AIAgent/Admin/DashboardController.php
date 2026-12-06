<?php

namespace App\Http\Controllers\AIAgent\Admin;

use App\Http\Controllers\Controller;
use App\Services\AIAgent\Core\Registry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(Registry $registry)
    {
        $ready = $registry->ready();
        $modules = $registry->modules();
        $progress = $registry->progress();

        $auditCount = $ready
            ? DB::table('ai_agent_audit')->count()
            : 0;

        return view('layouts.ai-agent.admin.dashboard', [
            'ready' => $ready,
            'modules' => $modules,
            'progress' => $progress,
            'auditCount' => $auditCount,
            'configuredCount' => count(array_filter($modules)),
            'completedCount' => count(array_filter($progress, function ($status) {
                return $status === 'completed';
            })),
        ]);
    }
}
