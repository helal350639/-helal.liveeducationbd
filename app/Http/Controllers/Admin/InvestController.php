<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
use App\Services\AdminBalanceApprovalService;

class InvestController extends Controller
{
    private function investors()
    {
        return [
            'helal' => 'Helal',
            'pranto' => 'Pranto',
            'juel_mia' => 'Juel Mia',
        ];
    }

    private function ensureTable()
    {
        abort_unless(Schema::hasTable('admin_balance_investments'), 503,
            'Admin Invest-এর database table তৈরি করা হয়নি। INSTALL_ADMIN_INVEST.sql ফাইলটি phpMyAdmin থেকে একবার চালান।');
    }

    private function dashboardData()
    {
        $this->ensureTable();
        $investors = $this->investors();
        $totals = [];
        foreach ($investors as $key => $name) {
            $totals[$key] = (float) DB::table('admin_balance_investments')
                ->where('investor_key', $key)->sum('amount');
        }

        return [
            'investors' => $investors,
            'totals' => $totals,
            'grandTotal' => (float) array_sum($totals),
            'entries' => DB::table('admin_balance_investments')
                ->orderBy('entry_date', 'desc')->orderBy('id', 'desc')->get(),
            'pendingRequests' => DB::table('admin_balance_approval_requests')->where('request_type', 'invest')->where('status', 'pending')->where('submitted_by', Auth::id())->orderByDesc('id')->get(),
            'editEntry' => null,
        ];
    }

    public function index()
    {
        return view('admin.balance.invest', $this->dashboardData());
    }

    public function store(Request $request)
    {
        $this->ensureTable();
        $data = $request->validate([
            'investor_key' => 'required|in:helal,pranto,juel_mia',
            'entry_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01|max:999999999999.99',
            'details' => 'required|string|max:5000',
        ], [
            'investor_key.required' => 'বিনিয়োগকারীর নাম নির্বাচন করুন।',
            'entry_date.required' => 'বিনিয়োগের তারিখ নির্বাচন করুন।',
            'amount.required' => 'টাকার পরিমাণ লিখুন।',
            'details.required' => 'বিনিয়োগের বিবরণ লিখুন।',
        ]);

        $names = $this->investors();
        $payload = [
            'investor_key' => $data['investor_key'],
            'investor_name' => $names[$data['investor_key']],
            'entry_date' => Carbon::parse($data['entry_date'], 'Asia/Dhaka')->format('Y-m-d'),
            'amount' => $data['amount'],
            'details' => trim($data['details']),
            'created_by' => Auth::id(),
        ];
        AdminBalanceApprovalService::submit('invest', 'create', $payload);

        return redirect()->route('admin.balance.invest')->with('success', 'Investment entry Approval-এর জন্য পাঠানো হয়েছে। অনুমোদন না হওয়া পর্যন্ত মূল হিসাবের সঙ্গে যুক্ত হবে না।');
    }

    public function edit($id)
    {
        $this->ensureTable();
        $data = $this->dashboardData();
        $data['editEntry'] = DB::table('admin_balance_investments')->where('id', $id)->first();
        abort_if(!$data['editEntry'], 404);
        return view('admin.balance.invest', $data);
    }

    public function update(Request $request, $id)
    {
        $this->ensureTable();
        $entry = DB::table('admin_balance_investments')->where('id', $id)->first();
        abort_if(!$entry, 404);
        $data = $request->validate([
            'investor_key' => 'required|in:helal,pranto,juel_mia',
            'entry_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01|max:999999999999.99',
            'details' => 'required|string|max:5000',
        ]);
        $names = $this->investors();
        $payload = [
            'investor_key' => $data['investor_key'],
            'investor_name' => $names[$data['investor_key']],
            'entry_date' => Carbon::parse($data['entry_date'], 'Asia/Dhaka')->format('Y-m-d'),
            'amount' => $data['amount'],
            'details' => trim($data['details']),
        ];
        AdminBalanceApprovalService::submit('invest', 'update', $payload, (int)$id, (array)$entry);
        return redirect()->route('admin.balance.invest')->with('success', 'পরিবর্তনের অনুরোধ Approval-এর জন্য পাঠানো হয়েছে।');
    }

    public function destroy($id)
    {
        $this->ensureTable();
        $entry = DB::table('admin_balance_investments')->where('id', $id)->first();
        abort_if(!$entry, 404);
        AdminBalanceApprovalService::submit('invest', 'delete', [], (int)$id, (array)$entry);
        return redirect()->route('admin.balance.invest')->with('success', 'মুছে ফেলার অনুরোধ Approval-এর জন্য পাঠানো হয়েছে।');
    }

    public function report($investor)
    {
        $this->ensureTable();
        $investors = $this->investors();
        abort_unless(isset($investors[$investor]), 404);
        $entryQuery = DB::table('admin_balance_investments as inv')
            ->leftJoin('users as entry_admin', 'entry_admin.id', '=', 'inv.created_by')
            ->where('inv.investor_key', $investor)
            ->orderBy('inv.entry_date', 'asc')->orderBy('inv.id', 'asc')
            ->select('inv.*', 'entry_admin.name as entry_admin_name');

        if (Schema::hasColumn('admin_balance_investments', 'approval_request_id')) {
            $entryQuery->leftJoin('admin_balance_approval_requests as approval_request', 'approval_request.id', '=', 'inv.approval_request_id')
                ->addSelect('approval_request.status as approval_status', 'approval_request.applied_at as approval_time');
        } else {
            $entryQuery->addSelect(DB::raw("'approved' as approval_status"), 'inv.created_at as approval_time');
        }
        if (!Schema::hasColumn('admin_balance_investments', 'transaction_id')) {
            $entryQuery->addSelect(DB::raw("CONCAT('LEGACY-INV-', LPAD(inv.id, 8, '0')) as transaction_id"));
        }
        $entries = $entryQuery->get();
        $total = (float) DB::table('admin_balance_investments')->where('investor_key', $investor)->sum('amount');
        return view('admin.balance.invest-report', [
            'investorKey' => $investor,
            'investorName' => $investors[$investor],
            'entries' => $entries,
            'total' => $total,
        ]);
    }
}
