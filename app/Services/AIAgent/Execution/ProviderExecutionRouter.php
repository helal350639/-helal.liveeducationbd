<?php

namespace App\Services\AIAgent\Execution;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class ProviderExecutionRouter
{
    public function generate(string $prompt, int $adminId): array
    {
        if (!config('ai_agent_execution.enabled')) {
            throw new ExecutionException('AI execution is disabled by the system switch.');
        }

        if (!Schema::hasTable('ai_agent_providers')
            || !Schema::hasTable('ai_agent_provider_usage_daily')
            || !Schema::hasTable('ai_agent_execution_logs')) {
            throw new ExecutionException('AI-003 database tables are not installed.');
        }

        $rows = DB::table('ai_agent_providers')
            ->where('enabled', 1)
            ->where('is_free', 1)
            ->whereNotNull('api_key_encrypted')
            ->where('api_key_encrypted', '<>', '')
            ->orderBy('priority')
            ->orderBy('id')
            ->get();

        $eligible = [];
        foreach ($rows as $row) {
            $policy = config('ai_agent_execution.providers.' . $row->provider_key, []);
            if (empty($policy['free_eligible']) || !empty($policy['locked'])) {
                continue;
            }
            try {
                $key = Crypt::decryptString($row->api_key_encrypted);
            } catch (Throwable $e) {
                $this->logAttempt($row, $adminId, 'blocked', 'key_decrypt_failed', null, 0, 0, 0);
                continue;
            }
            if ($key !== '') {
                $eligible[] = [$row, $key];
            }
        }

        if (!$eligible) {
            throw new ExecutionException('No eligible free provider is ready. Check provider enablement, Free flag and saved API keys.');
        }

        $failures = [];
        foreach ($eligible as [$provider, $apiKey]) {
            if (!$this->reserveDailySlot($provider->provider_key)) {
                $failures[] = $provider->display_name . ': daily request limit reached';
                continue;
            }

            $requestId = (string) Str::uuid();
            $started = microtime(true);
            try {
                $result = $provider->provider_key === 'gemini'
                    ? $this->callGemini($provider, $apiKey, $prompt)
                    : $this->callGroq($provider, $apiKey, $prompt);

                $latency = (int) round((microtime(true) - $started) * 1000);
                $this->finishDailySlot($provider->provider_key, true, $result['input_tokens'], $result['output_tokens']);
                $this->logAttempt($provider, $adminId, 'success', null, $requestId, $latency, $result['input_tokens'], $result['output_tokens']);

                return [
                    'text' => $result['text'],
                    'provider' => $provider->display_name,
                    'provider_key' => $provider->provider_key,
                    'model' => $provider->default_model,
                    'latency_ms' => $latency,
                    'input_tokens' => $result['input_tokens'],
                    'output_tokens' => $result['output_tokens'],
                    'request_id' => $requestId,
                ];
            } catch (Throwable $e) {
                $latency = (int) round((microtime(true) - $started) * 1000);
                $this->finishDailySlot($provider->provider_key, false, 0, 0);
                $this->logAttempt($provider, $adminId, 'failed', $this->safeErrorCode($e), $requestId, $latency, 0, 0);
                $failures[] = $provider->display_name . ': ' . $this->safeFailureMessage($e);
            }
        }

        throw new ExecutionException('All eligible providers failed or reached their daily limits. ' . implode(' | ', $failures));
    }

    private function callGemini(object $provider, string $apiKey, string $prompt): array
    {
        $base = rtrim(config('ai_agent_execution.providers.gemini.endpoint'), '/');
        $model = rawurlencode($provider->default_model);
        $response = Http::acceptJson()->withHeaders(['x-goog-api-key' => $apiKey])
            ->connectTimeout((int) config('ai_agent_execution.connect_timeout_seconds'))
            ->timeout((int) config('ai_agent_execution.timeout_seconds'))
            ->post($base . '/' . $model . ':generateContent', [
                'systemInstruction' => ['parts' => [['text' => 'You are the LEBD AI assistant. Be accurate, helpful, and concise. If uncertain, say so.']]],
                'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                'generationConfig' => ['maxOutputTokens' => (int) config('ai_agent_execution.max_output_tokens')],
            ]);

        if (!$response->successful()) {
            throw new ExecutionException('Gemini HTTP ' . $response->status());
        }
        $json = $response->json();
        $parts = data_get($json, 'candidates.0.content.parts', []);
        $text = collect($parts)->pluck('text')->filter()->implode("\n");
        if (trim($text) === '') {
            throw new ExecutionException('Gemini returned an empty response.');
        }
        return [
            'text' => $text,
            'input_tokens' => (int) data_get($json, 'usageMetadata.promptTokenCount', 0),
            'output_tokens' => (int) data_get($json, 'usageMetadata.candidatesTokenCount', 0),
        ];
    }

    private function callGroq(object $provider, string $apiKey, string $prompt): array
    {
        $response = Http::acceptJson()->withToken($apiKey)
            ->connectTimeout((int) config('ai_agent_execution.connect_timeout_seconds'))
            ->timeout((int) config('ai_agent_execution.timeout_seconds'))
            ->post(config('ai_agent_execution.providers.groq.endpoint'), [
                'model' => $provider->default_model,
                'messages' => [
                    ['role' => 'system', 'content' => 'You are the LEBD AI assistant. Be accurate, helpful, and concise. If uncertain, say so.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'max_tokens' => (int) config('ai_agent_execution.max_output_tokens'),
            ]);

        if (!$response->successful()) {
            throw new ExecutionException('Groq HTTP ' . $response->status());
        }
        $json = $response->json();
        $text = (string) data_get($json, 'choices.0.message.content', '');
        if (trim($text) === '') {
            throw new ExecutionException('Groq returned an empty response.');
        }
        return [
            'text' => $text,
            'input_tokens' => (int) data_get($json, 'usage.prompt_tokens', 0),
            'output_tokens' => (int) data_get($json, 'usage.completion_tokens', 0),
        ];
    }

    private function reserveDailySlot(string $providerKey): bool
    {
        $limit = max(1, (int) config('ai_agent_execution.daily_request_limit_per_provider', 100));
        $today = now()->toDateString();
        return DB::transaction(function () use ($providerKey, $today, $limit) {
            DB::table('ai_agent_provider_usage_daily')->insertOrIgnore([
                'provider_key' => $providerKey, 'usage_date' => $today,
                'request_count' => 0, 'success_count' => 0, 'failure_count' => 0,
                'input_tokens' => 0, 'output_tokens' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $usage = DB::table('ai_agent_provider_usage_daily')
                ->where('provider_key', $providerKey)->where('usage_date', $today)
                ->lockForUpdate()->first();
            if (!$usage || (int) $usage->request_count >= $limit) {
                return false;
            }
            DB::table('ai_agent_provider_usage_daily')->where('id', $usage->id)->update([
                'request_count' => DB::raw('request_count + 1'), 'updated_at' => now(),
            ]);
            return true;
        });
    }

    private function finishDailySlot(string $providerKey, bool $success, int $input, int $output): void
    {
        DB::table('ai_agent_provider_usage_daily')->where('provider_key', $providerKey)
            ->where('usage_date', now()->toDateString())->update([
                'success_count' => DB::raw('success_count + ' . ($success ? 1 : 0)),
                'failure_count' => DB::raw('failure_count + ' . ($success ? 0 : 1)),
                'input_tokens' => DB::raw('input_tokens + ' . max(0, $input)),
                'output_tokens' => DB::raw('output_tokens + ' . max(0, $output)),
                'updated_at' => now(),
            ]);
    }

    private function logAttempt(object $provider, int $adminId, string $status, ?string $errorCode, ?string $requestId, int $latency, int $input, int $output): void
    {
        DB::table('ai_agent_execution_logs')->insert([
            'request_id' => $requestId,
            'provider_key' => $provider->provider_key,
            'model' => $provider->default_model,
            'admin_user_id' => $adminId,
            'status' => $status,
            'error_code' => $errorCode,
            'latency_ms' => max(0, $latency),
            'input_tokens' => max(0, $input),
            'output_tokens' => max(0, $output),
            'created_at' => now(),
        ]);
    }

    private function safeErrorCode(Throwable $e): string
    {
        if (preg_match('/HTTP (\d{3})/', $e->getMessage(), $m)) return 'http_' . $m[1];
        if (str_contains($e->getMessage(), 'empty response')) return 'empty_response';
        return 'provider_error';
    }

    private function safeFailureMessage(Throwable $e): string
    {
        if (preg_match('/HTTP (\d{3})/', $e->getMessage(), $m)) return 'HTTP ' . $m[1];
        if (str_contains($e->getMessage(), 'empty response')) return 'empty response';
        return 'network or provider error';
    }
}
