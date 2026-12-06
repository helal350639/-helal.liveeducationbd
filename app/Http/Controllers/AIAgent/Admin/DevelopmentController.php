<?php

namespace App\Http\Controllers\AIAgent\Admin;

use App\Http\Controllers\Controller;
use App\Services\AIAgent\Core\Registry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DevelopmentController extends Controller
{
    public function plan()
    {
        return view('layouts.ai-agent.admin.plan');
    }

    public function changelog()
    {
        return view('layouts.ai-agent.admin.changelog');
    }

    public function index(Registry $registry)
    {
        return view('layouts.ai-agent.admin.progress', [
            'ready' => $registry->ready(),
            'progress' => $registry->progress(),
        ]);
    }

    public function update(Request $request, Registry $registry, $phase)
    {
        abort_unless($registry->ready(), 503, 'AI Agent database tables are not installed.');
        abort_unless(
            ctype_digit((string) $phase)
                && array_key_exists((int) $phase, config('ai_agent.phases', [])),
            404
        );

        $data = $request->validate([
            'status' => ['required', 'in:pending,in_progress,testing,completed,blocked'],
        ]);

        DB::transaction(function () use ($request, $registry, $phase, $data) {
            $row = DB::table('ai_agent_progress')
                ->where('phase', $phase)
                ->lockForUpdate()
                ->first();

            abort_unless($row, 503, 'The requested development phase is missing.');

            $before = (string) $row->status;
            $after = (string) $data['status'];

            DB::table('ai_agent_progress')
                ->where('phase', $phase)
                ->update([
                    'status' => $after,
                    'updated_at' => now(),
                ]);

            if ($before !== $after) {
                $registry->audit(
                    $request->user()->id,
                    'progress.update',
                    (string) $phase,
                    $before,
                    $after
                );
            }
        });

        return redirect()
            ->route('admin.ai-agent.progress')
            ->with('ai_notice', 'Development progress saved.');
    }
}
