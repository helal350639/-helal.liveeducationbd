<?php

namespace App\Services\AIAgent\Core;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Registry
{
    public function ready(): bool
    {
        return Schema::hasTable('ai_agent_modules')
            && Schema::hasTable('ai_agent_progress')
            && Schema::hasTable('ai_agent_audit');
    }

    public function modules(): array
    {
        if (!Schema::hasTable('ai_agent_modules')) {
            return [];
        }

        return DB::table('ai_agent_modules')
            ->pluck('enabled', 'module_key')
            ->map(function ($value) {
                return (bool) $value;
            })
            ->all();
    }

    /**
     * Effective runtime permission. A module is not executable unless
     * the master switch is ON. Paid execution is hard-locked in this release.
     */
    public function enabled(string $key): bool
    {
        if (!array_key_exists($key, config('ai_agent.modules', []))) {
            return false;
        }

        if ($key === 'paid' && !config('ai_agent.paid_execution_available', false)) {
            return false;
        }

        $modules = $this->modules();

        if ($key === 'master') {
            return !empty($modules['master']);
        }

        return !empty($modules['master']) && !empty($modules[$key]);
    }

    public function progress(): array
    {
        if (!Schema::hasTable('ai_agent_progress')) {
            return [];
        }

        return DB::table('ai_agent_progress')
            ->pluck('status', 'phase')
            ->all();
    }

    public function audit($userId, string $action, string $target, $before, $after): void
    {
        if (!Schema::hasTable('ai_agent_audit')) {
            return;
        }

        DB::table('ai_agent_audit')->insert([
            'user_id' => $userId,
            'action' => $action,
            'target' => $target,
            'before_value' => is_scalar($before) ? (string) $before : null,
            'after_value' => is_scalar($after) ? (string) $after : null,
            'created_at' => now(),
        ]);
    }
}
