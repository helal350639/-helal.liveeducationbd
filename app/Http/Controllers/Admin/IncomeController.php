<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
use App\Services\AdminBalanceApprovalService;

class IncomeController extends Controller
{
    private function categoryOptions(): array
    {
        if (!Schema::hasTable('admin_balance_income_categories')) {
            return [];
        }

        return DB::table('admin_balance_income_categories')
            ->orderBy('name')
            ->pluck('name', 'name')
            ->toArray();
    }

    private function pageData(int $month, int $year): array
    {
        $ledgerQuery = DB::table('admin_balance_incomes as i')
            ->leftJoin('users as entry_admin', 'entry_admin.id', '=', 'i.created_by')
            ->whereYear('i.entry_at', $year)
            ->whereMonth('i.entry_at', $month)
            ->orderBy('i.entry_at', 'asc')
            ->orderBy('i.id', 'asc')
            ->select('i.*', 'entry_admin.name as entry_admin_name');

        if (Schema::hasColumn('admin_balance_incomes', 'approval_request_id')) {
            $ledgerQuery->leftJoin('admin_balance_approval_requests as approval_request', 'approval_request.id', '=', 'i.approval_request_id')
                ->addSelect('approval_request.status as approval_status', 'approval_request.applied_at as approval_time');
        } else {
            $ledgerQuery->addSelect(DB::raw("'approved' as approval_status"), 'i.created_at as approval_time');
        }

        if (!Schema::hasColumn('admin_balance_incomes', 'transaction_id')) {
            $ledgerQuery->addSelect(DB::raw("CONCAT('LEGACY-INCOME-', LPAD(i.id, 8, '0')) as transaction_id"));
        }

        $incomes = $ledgerQuery->get();

        $now = Carbon::now('Asia/Dhaka');

        return [
            'section' => 'Income',
            'sectionBn' => 'আয় হিসাব',
            'incomes' => $incomes,
            'pendingRequests' => DB::table('admin_balance_approval_requests')->where('request_type', 'income')->where('status', 'pending')->where('submitted_by', Auth::id())->orderByDesc('id')->get(),
            'monthlyTotal' => (float) DB::table('admin_balance_incomes')
                ->whereYear('entry_at', $year)
                ->whereMonth('entry_at', $month)
                ->sum('amount'),
            'selectedMonth' => $month,
            'selectedYear' => $year,
            'years' => range(max(2020, $now->year - 5), $now->year + 1),
            'nowDhaka' => $now->format('Y-m-d\TH:i'),
            'incomeHeads' => $this->categoryOptions(),
            'monthLabel' => Carbon::createFromDate($year, $month, 1)
                ->locale('bn')->translatedFormat('F Y'),
            'archiveMode' => false,
        ];
    }

    public function index(Request $request)
    {
        // Main Income page always shows the current Bangladesh month.
        $now = Carbon::now('Asia/Dhaka');

        return view('admin.balance.income', $this->pageData($now->month, $now->year) + [
            'editIncome' => null,
            'archiveMode' => false,
        ]);
    }

    public function archive(Request $request)
    {
        $now = Carbon::now('Asia/Dhaka');
        $month = (int) $request->input('month', $now->copy()->subMonth()->month);
        $year = (int) $request->input('year', $now->copy()->subMonth()->year);

        if ($month < 1 || $month > 12 || $year < 2000 || $year > $now->year) {
            $previous = $now->copy()->subMonth();
            $month = $previous->month;
            $year = $previous->year;
        }

        $data = $this->pageData($month, $year);
        $data['archiveMode'] = true;
        $data['editIncome'] = null;

        return view('admin.balance.income', $data);
    }

    public function edit($id)
    {
        $income = DB::table('admin_balance_incomes')->where('id', $id)->first();
        abort_if(!$income, 404);

        $date = Carbon::parse($income->entry_at, 'Asia/Dhaka');
        $data = $this->pageData($date->month, $date->year);
        $data['editIncome'] = $income;
        $data['editDateTime'] = $date->format('Y-m-d\TH:i');
        $data['archiveMode'] = true;

        // Keep a historical category selectable even if it was removed from the category list.
        if (!array_key_exists($income->income_head, $data['incomeHeads'])) {
            $data['incomeHeads'][$income->income_head] = $income->income_head;
        }

        return view('admin.balance.income', $data);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'entries' => 'required|array|min:1|max:50',
            'entries.*.entry_at' => 'required|date',
            'entries.*.income_head' => 'required|string|max:120',
            'entries.*.amount' => 'required|numeric|min:0.01|max:9999999999.99',
        ], [
            'entries.required' => 'কমপক্ষে একটি আয়ের এন্ট্রি যোগ করুন।',
            'entries.*.entry_at.required' => 'তারিখ ও সময় আবশ্যক।',
            'entries.*.income_head.required' => 'ম্যানুয়ালি যোগ করা আয়ের খাত নির্বাচন করুন।',
            'entries.*.amount.required' => 'টাকার পরিমাণ লিখুন।',
        ]);

        $validCategories = array_values($this->categoryOptions());
        foreach ($validated['entries'] as $entry) {
            if (!in_array($entry['income_head'], $validCategories, true)) {
                return back()->withErrors([
                    'income_category' => 'এই আয়ের খাতটি তালিকায় নেই। আগে নতুন আয়ের উৎস যোগ করুন।'
                ])->withInput();
            }
        }

        $rows = array_map(function ($entry) {
            return [
                'entry_at' => Carbon::parse($entry['entry_at'], 'Asia/Dhaka')->timezone('Asia/Dhaka')->format('Y-m-d H:i:s'),
                'income_head' => trim($entry['income_head']),
                'other_description' => null,
                'amount' => $entry['amount'],
                'created_by' => Auth::id(),
            ];
        }, $validated['entries']);
        AdminBalanceApprovalService::submit('income', 'create', ['entries' => $rows]);

        $firstEntry = $validated['entries'][0];
        $savedAt = Carbon::parse($firstEntry['entry_at'], 'Asia/Dhaka');

        $now = Carbon::now('Asia/Dhaka');
        $targetRoute = ($savedAt->month === $now->month && $savedAt->year === $now->year)
            ? 'admin.balance.income'
            : 'admin.balance.income.archive';

        return redirect()->route($targetRoute, [
            'month' => $savedAt->month,
            'year' => $savedAt->year,
        ])->with('success', 'আয়ের এন্ট্রি সফলভাবে সংরক্ষণ করা হয়েছে।');
    }

    public function update(Request $request, $id)
    {
        $income = DB::table('admin_balance_incomes')->where('id', $id)->first();
        abort_if(!$income, 404);

        $validated = $request->validate([
            'entry_at' => 'required|date',
            'income_head' => 'required|string|max:120',
            'amount' => 'required|numeric|min:0.01|max:9999999999.99',
        ]);

        $validCategories = array_values($this->categoryOptions());
        if (!in_array($validated['income_head'], $validCategories, true) &&
            $validated['income_head'] !== $income->income_head) {
            return back()->withErrors([
                'income_category' => 'এই আয়ের খাতটি তালিকায় নেই। আগে নতুন আয়ের উৎস যোগ করুন।'
            ])->withInput();
        }

        $date = Carbon::parse($validated['entry_at'], 'Asia/Dhaka');

        $payload = [
            'entry_at' => $date->timezone('Asia/Dhaka')->format('Y-m-d H:i:s'),
            'income_head' => trim($validated['income_head']),
            'other_description' => null,
            'amount' => $validated['amount'],
        ];
        AdminBalanceApprovalService::submit('income', 'update', $payload, (int)$id, (array)$income);


        $now = Carbon::now('Asia/Dhaka');
        $targetRoute = ($date->month === $now->month && $date->year === $now->year)
            ? 'admin.balance.income'
            : 'admin.balance.income.archive';

        return redirect()->route($targetRoute, [
            'month' => $date->month,
            'year' => $date->year,
        ])->with('success', 'আয়ের তথ্য সফলভাবে আপডেট হয়েছে।');
    }

    public function destroy($id)
    {
        $income = DB::table('admin_balance_incomes')->where('id', $id)->first();
        abort_if(!$income, 404);

        $date = Carbon::parse($income->entry_at, 'Asia/Dhaka');

        AdminBalanceApprovalService::submit('income', 'delete', [], (int)$id, (array)$income);

        $now = Carbon::now('Asia/Dhaka');
        $targetRoute = ($date->month === $now->month && $date->year === $now->year)
            ? 'admin.balance.income'
            : 'admin.balance.income.archive';

        return redirect()->route($targetRoute, [
            'month' => $date->month,
            'year' => $date->year,
        ])->with('success', 'আয়ের এন্ট্রি মুছে ফেলা হয়েছে।');
    }

    public function storeCategory(Request $request)
    {
        if (!Schema::hasTable('admin_balance_income_categories')) {
            return response()->json([
                'message' => 'Category table তৈরি করা হয়নি। phpMyAdmin SQL চালান।'
            ], 500);
        }

        $data = $request->validate([
            'name' => 'required|string|max:120',
        ]);

        $name = trim($data['name']);
        $exists = DB::table('admin_balance_income_categories')
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'এই আয়ের উৎসটি আগে থেকেই রয়েছে।',
                'name' => $name,
            ], 422);
        }

        $id = DB::table('admin_balance_income_categories')->insertGetId([
            'name' => $name,
            'created_by' => Auth::id(),
            'created_at' => Carbon::now('Asia/Dhaka'),
            'updated_at' => Carbon::now('Asia/Dhaka'),
        ]);

        return response()->json([
            'message' => 'নতুন আয়ের উৎস যোগ হয়েছে।',
            'category' => ['id' => $id, 'name' => $name],
        ]);
    }
}
