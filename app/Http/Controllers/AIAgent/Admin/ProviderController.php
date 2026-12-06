<?php

namespace App\Http\Controllers\AIAgent\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class ProviderController extends Controller
{
    private function ready(): bool
    {
        return Schema::hasTable('ai_agent_providers');
    }

    public function index()
    {
        $ready = $this->ready();
        $providers = [];

        if ($ready) {
            $providers = DB::table('ai_agent_providers')
                ->orderBy('priority')
                ->orderBy('display_name')
                ->get()
                ->map(function ($row) {
                    $row->has_api_key = !empty($row->api_key_encrypted);
                    unset($row->api_key_encrypted);
                    return $row;
                })->all();
        }

        return view('layouts.ai-agent.admin.providers', [
            'ready' => $ready,
            'providers' => $providers,
        ]);
    }

    public function update(Request $request, string $key)
    {
        abort_unless($this->ready(), 503, 'Provider table is not installed.');
        $presets = config('ai_agent_providers.providers', []);
        abort_unless(isset($presets[$key]), 404);

        $data = $request->validate([
            'api_key' => ['nullable', 'string', 'max:4096'],
            'default_model' => ['required', 'string', 'max:120'],
            'priority' => ['required', 'integer', 'min:1', 'max:999'],
            'enabled' => ['required', 'boolean'],
        ]);

        if ($key === 'openai' && (bool) $data['enabled']) {
            return back()->withErrors([
                'provider' => 'OpenAI is paid and remains locked until Budget & Usage controls are implemented.',
            ]);
        }

        $existing = DB::table('ai_agent_providers')->where('provider_key', $key)->first();
        abort_unless($existing, 503, 'Provider seed row is missing. Re-import the provider installer.');

        $update = [
            'default_model' => $data['default_model'],
            'priority' => $data['priority'],
            'enabled' => (int) $data['enabled'],
            'updated_at' => now(),
        ];

        if ($request->filled('api_key')) {
            $update['api_key_encrypted'] = Crypt::encryptString(trim($data['api_key']));
        }

        DB::table('ai_agent_providers')->where('provider_key', $key)->update($update);

        if ((int) $existing->enabled !== (int) $data['enabled']) {
            try {
                app(\App\Services\AIAgent\Core\Registry::class)->audit(
                    $request->user()->id,
                    'provider.toggle',
                    $key,
                    (int) $existing->enabled,
                    (int) $data['enabled']
                );
            } catch (\Throwable $e) {
                // Provider settings must still save if legacy audit service is unavailable.
                report($e);
            }
        }

        return redirect()->route('admin.ai-agent.providers')
            ->with('ai_notice', $presets[$key]['name'] . ' settings saved. API key is stored encrypted.');
    }

    public function test(Request $request, string $key)
    {
        abort_unless($this->ready(), 503, 'Provider table is not installed.');
        $presets = config('ai_agent_providers.providers', []);
        abort_unless(isset($presets[$key]), 404);

        $row = DB::table('ai_agent_providers')->where('provider_key', $key)->first();
        abort_unless($row, 404, 'Provider is not configured.');

        if (empty($row->api_key_encrypted)) {
            return back()->withErrors(['provider' => 'Add and save an API key before testing this connection.']);
        }

        try {
            $apiKey = Crypt::decryptString($row->api_key_encrypted);
        } catch (\Throwable $e) {
            return back()->withErrors(['provider' => 'Saved API key could not be decrypted. Check that APP_KEY has not changed.']);
        }

        $preset = $presets[$key];
        try {
            $client = Http::timeout(15)->acceptJson();
            $response = $preset['auth'] === 'query'
                ? $client->get($preset['test_url'], ['key' => $apiKey])
                : $client->withToken($apiKey)->get($preset['test_url']);

            $ok = $response->successful();
            $status = $ok ? 'success' : 'failed';
            $message = $ok
                ? 'Connection successful. Provider API key was accepted.'
                : 'Provider returned HTTP ' . $response->status() . '. Check the API key and provider account.';
        } catch (\Throwable $e) {
            $ok = false;
            $status = 'failed';
            $message = 'Connection could not be completed. Check internet access, TLS and provider availability.';
        }

        DB::table('ai_agent_providers')->where('provider_key', $key)->update([
            'last_tested_at' => now(),
            'last_test_status' => $status,
            'last_test_message' => $message,
            'updated_at' => now(),
        ]);

        try {
            app(\App\Services\AIAgent\Core\Registry::class)->audit(
                $request->user()->id,
                'provider.connection_test',
                $key,
                null,
                $status
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with($ok ? 'ai_notice' : 'ai_provider_error', $message);
    }
}
