<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;

class AdminBalanceApprovalController extends Controller
{
    private function superAdminOnly(): void
    {
        abort_unless(Auth::check() && Auth::user()->hasRole('SuperAdmin'), 403);
    }

    private function approverOnly(): void
    {
        abort_unless(Auth::check() && DB::table('admin_balance_approvers')
            ->where('user_id', Auth::id())->exists(), 403, 'আপনি Admin Balance-এর অনুমোদিত Approver নন।');
    }

    public function settings()
    {
        $this->superAdminOnly();
        $users = User::query()
            ->join('role_user', 'role_user.user_id', '=', 'users.id')
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->whereIn('roles.name', ['Admin', 'SuperAdmin'])
            ->where('users.status', 'Active')
            ->select('users.id', 'users.name', 'users.email', 'roles.name as role_name')
            ->distinct()
            ->orderBy('users.name')->get();

        $selected = DB::table('admin_balance_approvers')->pluck('user_id')->all();
        if (empty($selected)) {
            $preferredNames = ['মোঃ জুয়েল মিয়া', 'মোঃ মনিরুজ্জামান প্রান্ত', 'মোঃ হেলাল হোসেন', 'Juel Mia', 'Moniruzzaman Pranto', 'Helal Hossain'];
            $selected = $users->filter(function ($user) use ($preferredNames) {
                return in_array(trim($user->name), $preferredNames, true);
            })->sortBy(function ($user) use ($preferredNames) {
                return array_search(trim($user->name), $preferredNames, true);
            })->take(3)->pluck('id')->values()->all();
        }
        return view('admin.balance.approval-settings', compact('users', 'selected'));
    }

    public function saveSettings(Request $request)
    {
        $this->superAdminOnly();
        $data = $request->validate([
            'approver_ids' => 'required|array|size:3',
            'approver_ids.*' => 'required|integer|distinct|exists:users,id',
        ], [
            'approver_ids.size' => 'ঠিক ৩ জন Approver নির্বাচন করতে হবে।',
        ]);

        $validCount = DB::table('role_user')
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->join('users', 'users.id', '=', 'role_user.user_id')
            ->whereIn('roles.name', ['Admin', 'SuperAdmin'])
            ->where('users.status', 'Active')
            ->whereIn('role_user.user_id', $data['approver_ids'])
            ->distinct('role_user.user_id')->count('role_user.user_id');

        abort_unless($validCount === 3, 422, 'নির্বাচিত ৩ জনই Active Admin অথবা SuperAdmin হতে হবে।');

        DB::transaction(function () use ($data) {
            DB::table('admin_balance_approvers')->delete();
            foreach ($data['approver_ids'] as $id) {
                DB::table('admin_balance_approvers')->insert([
                    'user_id' => $id,
                    'assigned_by' => Auth::id(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return back()->with('success', 'Admin Balance-এর ৩ জন Approver সংরক্ষণ হয়েছে।');
    }

    public function index()
    {
        $this->approverOnly();
        $requests = DB::table('admin_balance_approval_requests as r')
            ->leftJoin('users as u', 'u.id', '=', 'r.submitted_by')
            ->select('r.*', 'u.name as submitter_name')
            ->where('r.status', 'pending')
            ->orderByDesc('r.id')->paginate(25);

        $myVotes = DB::table('admin_balance_approval_votes')
            ->whereIn('request_id', $requests->pluck('id'))
            ->where('approver_user_id', Auth::id())
            ->pluck('decision', 'request_id');

        $configuredApprovers = DB::table('admin_balance_approvers as a')
            ->join('users as u', 'u.id', '=', 'a.user_id')
            ->select('u.id', 'u.name')->orderBy('a.id')->get();
        $voteRows = DB::table('admin_balance_approval_votes')
            ->whereIn('request_id', $requests->pluck('id'))
            ->get()->groupBy('request_id');

        return view('admin.balance.approval-index', compact('requests', 'myVotes', 'configuredApprovers', 'voteRows'));
    }

    public function show($id)
    {
        $this->approverOnly();
        $request = DB::table('admin_balance_approval_requests as r')
            ->leftJoin('users as u', 'u.id', '=', 'r.submitted_by')
            ->select('r.*', 'u.name as submitter_name')
            ->where('r.id', $id)->first();
        abort_if(!$request, 404);

        $votes = DB::table('admin_balance_approval_votes as v')
            ->join('users as u', 'u.id', '=', 'v.approver_user_id')
            ->where('v.request_id', $id)
            ->select('v.*', 'u.name as approver_name')->orderBy('v.id')->get();

        $myVote = DB::table('admin_balance_approval_votes')
            ->where('request_id', $id)->where('approver_user_id', Auth::id())->value('decision');

        // Always show all three configured approvers, including those who have not voted yet.
        $approvers = DB::table('admin_balance_approvers as a')
            ->join('users as u', 'u.id', '=', 'a.user_id')
            ->leftJoin('admin_balance_approval_votes as v', function ($join) use ($id) {
                $join->on('v.approver_user_id', '=', 'a.user_id')
                    ->where('v.request_id', '=', $id);
            })
            ->select('u.id', 'u.name', 'v.decision', 'v.note', 'v.created_at as decided_at')
            ->orderBy('a.id')->get();

        return view('admin.balance.approval-show', compact('request', 'votes', 'myVote', 'approvers'));
    }

    private function applyApprovedRequest(object $item): void
    {
        $payload = json_decode($item->payload, true) ?: [];
        $now = now();
        $map = [
            'invest' => ['table' => 'admin_balance_investments', 'date' => 'entry_date'],
            'income' => ['table' => 'admin_balance_incomes', 'date' => 'entry_at'],
            'cost' => ['table' => 'admin_balance_costs', 'date' => 'entry_at'],
        ];
        abort_unless(isset($map[$item->request_type]), 422, 'Unknown Admin Balance request type.');
        $table = $map[$item->request_type]['table'];

        if ($item->action_type === 'delete') {
            abort_unless($item->target_id, 422, 'Delete request is missing its target record.');
            DB::table($table)->where('id', $item->target_id)->delete();
            return;
        }

        $codePrefix = 'LEBD-' . strtoupper(substr($item->request_type, 0, 3)) . '-' . str_pad((string) $item->id, 8, '0', STR_PAD_LEFT);

        if ($item->action_type === 'update') {
            abort_unless($item->target_id, 422, 'Update request is missing its target record.');
            $payload['updated_at'] = $now;
            if (Schema::hasColumn($table, 'approval_request_id')) {
                $payload['approval_request_id'] = $item->id;
            }
            if (Schema::hasColumn($table, 'transaction_id')) {
                $payload['transaction_id'] = $codePrefix;
            }
            DB::table($table)->where('id', $item->target_id)->update($payload);
            return;
        }

        abort_unless($item->action_type === 'create', 422, 'Unsupported approval action.');
        $rows = isset($payload['entries']) ? $payload['entries'] : [$payload];
        foreach ($rows as $index => $row) {
            $row['created_at'] = $now;
            $row['updated_at'] = $now;
            if (Schema::hasColumn($table, 'approval_request_id')) {
                $row['approval_request_id'] = $item->id;
            }
            if (Schema::hasColumn($table, 'transaction_id')) {
                $row['transaction_id'] = $codePrefix . '-' . str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
            }
            DB::table($table)->insert($row);
        }
    }

    public function decide(Request $request, $id)
    {
        $this->approverOnly();
        $data = $request->validate([
            'decision' => 'required|in:approve,reject',
            'note' => 'nullable|string|max:1000',
            'fingerprint_token' => 'required|string|min:40|max:100',
        ]);

        $fingerprintKey = 'admin-fingerprint-approval:' . hash('sha256', $data['fingerprint_token']);
        $verified = Cache::pull($fingerprintKey);
        abort_unless($verified && (int) $verified['user_id'] === (int) Auth::id()
            && (int) $verified['request_id'] === (int) $id
            && $verified['decision'] === $data['decision'], 403, 'Fingerprint verification is required for this exact approval action.');

        DB::transaction(function () use ($id, $data) {
            $item = DB::table('admin_balance_approval_requests')->where('id', $id)->lockForUpdate()->first();
            abort_if(!$item || $item->status !== 'pending', 404);
            abort_if((int)$item->submitted_by === (int)Auth::id(), 403, 'নিজের Request নিজে Approve/Reject করা যাবে না।');

            $already = DB::table('admin_balance_approval_votes')
                ->where('request_id', $id)->where('approver_user_id', Auth::id())->exists();
            abort_if($already, 422, 'আপনি এই Request-এ ইতোমধ্যে সিদ্ধান্ত দিয়েছেন।');

            DB::table('admin_balance_approval_votes')->insert([
                'request_id' => $id,
                'approver_user_id' => Auth::id(),
                'decision' => $data['decision'],
                'note' => $data['note'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($data['decision'] === 'reject') {
                DB::table('admin_balance_approval_requests')->where('id', $id)->update([
                    'status' => 'rejected', 'updated_at' => now()
                ]);
                return;
            }

            $approvals = DB::table('admin_balance_approval_votes')
                ->where('request_id', $id)->where('decision', 'approve')->count();

            if ($approvals >= 2) {
                $this->applyApprovedRequest($item);
                DB::table('admin_balance_approval_requests')->where('id', $id)->update([
                    'status' => 'approved', 'approved_count' => $approvals, 'applied_at' => now(), 'updated_at' => now()
                ]);
            } else {
                DB::table('admin_balance_approval_requests')->where('id', $id)->update([
                    'approved_count' => $approvals, 'updated_at' => now()
                ]);
            }
        });

        return redirect()->route('admin.balance.approvals.index')
            ->with('success', 'আপনার সিদ্ধান্ত সংরক্ষণ হয়েছে।');
    }
}
