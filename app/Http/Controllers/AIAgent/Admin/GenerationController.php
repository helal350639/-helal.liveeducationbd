<?php

namespace App\Http\Controllers\AIAgent\Admin;

use App\Http\Controllers\Controller;
use App\Services\AIAgent\Execution\ExecutionException;
use App\Services\AIAgent\Execution\ProviderExecutionRouter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GenerationController extends Controller
{
    public function index()
    {
        return view('layouts.ai-agent.admin.generation', [
            'enabled' => (bool) config('ai_agent_execution.enabled'),
            'dailyLimit' => (int) config('ai_agent_execution.daily_request_limit_per_provider', 100),
            'dailyUsage' => Schema::hasTable('ai_agent_provider_usage_daily')
                ? DB::table('ai_agent_provider_usage_daily')->where('usage_date', now()->toDateString())->orderBy('provider_key')->get() : collect(),
            'recentLogs' => Schema::hasTable('ai_agent_execution_logs')
                ? DB::table('ai_agent_execution_logs')->orderByDesc('id')->limit(10)->get() : collect(),
        ]);
    }

    public function generate(Request $request, ProviderExecutionRouter $router)
    {
        $data = $request->validate([
            'prompt' => ['required', 'string', 'min:2', 'max:' . (int) config('ai_agent_execution.max_prompt_characters', 6000)],
        ]);

        try {
            $result = $router->generate(trim($data['prompt']), (int) $request->user()->id);
            return back()->with('generation_result', $result)->with('ai_notice', 'AI generation completed successfully.');
        } catch (ExecutionException $e) {
            return back()->withInput()->withErrors(['generation' => $e->getMessage()]);
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->withErrors(['generation' => 'Generation failed due to an internal error. Check the application log.']);
        }
    }
}
