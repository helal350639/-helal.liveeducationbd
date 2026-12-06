<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminBalanceApprovalService
{
    /**
     * Store an approval request using the columns that actually exist in
     * the supplied LEBD database schema.
     *
     * Existing schema:
     * id, request_type, action_type, target_id, submitted_by, payload,
     * before_data, status, approved_count, applied_at, created_at, updated_at
     */
    public static function submit(
        string $type,
        string $action,
        array $payload,
        ?int $targetId = null,
        ?array $before = null
    ): int {
        foreach ([
            'admin_balance_approval_requests',
            'admin_balance_approval_votes',
            'admin_balance_approvers',
        ] as $table) {
            abort_unless(
                Schema::hasTable($table),
                503,
                "Required approval table {$table} is missing."
            );
        }

        abort_unless(
            in_array($type, ['invest', 'income', 'cost'], true),
            422,
            'Invalid Admin Balance request type.'
        );

        abort_unless(
            in_array($action, ['create', 'update', 'delete'], true),
            422,
            'Invalid Admin Balance action type.'
        );

        $userId = Auth::id();
        abort_unless($userId, 403, 'Please login before submitting an approval request.');

        return DB::table('admin_balance_approval_requests')->insertGetId([
            'request_type' => $type,
            'action_type' => $action,
            'target_id' => $targetId,
            'submitted_by' => $userId,
            'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'before_data' => $before
                ? json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : null,
            'status' => 'pending',
            'approved_count' => 0,
            'applied_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
