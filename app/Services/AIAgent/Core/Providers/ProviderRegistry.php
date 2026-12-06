<?php

namespace App\Services\AIAgent\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;

class ProviderRegistry
{
    public function ready(): bool
    {
        return Schema::hasTable('ai_agent_providers');
    }

    public function all(): array
    {
        if (!$this->ready()) {
            return [];
        }

        return DB::table('ai_agent_providers')
            ->orderBy('priority')
            ->orderBy('display_name')
            ->get()
            ->map(function ($row) {
                $row->has_api_key = !empty($row->api_key_encrypted);
                unset($row->api_key_encrypted);
                return $row;
            })->all();
    }

    public function get(string $key)
    {
        if (!$this->ready()) {
            return null;
        }

        return DB::table('ai_agent_providers')->where('provider_key', $key)->first();
    }

    public function decryptKey($row): ?string
    {
        if (!$row || empty($row->api_key_encrypted)) {
            return null;
        }

        try {
            return Crypt::decryptString($row->api_key_encrypted);
        } catch (DecryptException $e) {
            return null;
        }
    }
}
