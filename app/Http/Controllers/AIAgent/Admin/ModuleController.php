<?php

namespace App\Http\Controllers\AIAgent\Admin;

use App\Http\Controllers\Controller;
use App\Services\AIAgent\Core\Registry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ModuleController extends Controller
{
    public function index(Registry $registry)
    {
        return view('layouts.ai-agent.admin.modules', [
            'ready' => $registry->ready(),
            'modules' => $registry->modules(),
        ]);
    }

    public function update(Request $request, Registry $registry, string $key)
    {
        abort_unless($registry->ready(), 503, 'AI Agent database tables are not installed.');
        abort_unless(array_key_exists($key, config('ai_agent.modules', [])), 404);

        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        // Paid API is intentionally locked until the Provider Manager release
        // is implemented, tested, and explicitly enabled in a future version.
        if ($key === 'paid' && (bool) $data['enabled'] === true) {
            return back()->withErrors([
                'module' => 'Paid API Access is locked until the Provider Manager is implemented.',
            ]);
        }

        DB::transaction(function () use ($request, $registry, $key, $data) {
            $row = DB::table('ai_agent_modules')
                ->where('module_key', $key)
                ->lockForUpdate()
                ->first();

            abort_unless($row, 503, 'The requested AI Agent module is missing from the database.');

            $before = (int) $row->enabled;
            $after = (int) ((bool) $data['enabled']);

            DB::table('ai_agent_modules')
                ->where('module_key', $key)
                ->update([
                    'enabled' => $after,
                    'updated_at' => now(),
                ]);

            if ($before !== $after) {
                $registry->audit(
                    $request->user()->id,
                    'module.toggle',
                    $key,
                    $before,
                    $after
                );
            }
        });

        return redirect()
            ->route('admin.ai-agent.modules')
            ->with('ai_notice', config('ai_agent.modules')[$key] . ' setting saved.');
    }
}
