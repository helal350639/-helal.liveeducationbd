<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use App\Models\WithdrawRequest;
use App\Models\Student;

class WithdrawController extends Controller
{
    private function filteredQuery(array $filters)
    {
        $query = WithdrawRequest::with('student');

        // Report month/year follows the date the withdrawal was processed.
        // Approved requests use approved_at; pending/rejected (or legacy rows
        // without approved_at) fall back to the original request created_at.
        if (!empty($filters['month'])) {
            $query->whereRaw(
                'MONTH(COALESCE(approved_at, created_at)) = ?',
                [(int) $filters['month']]
            );
        }
        if (!empty($filters['year'])) {
            $query->whereRaw(
                'YEAR(COALESCE(approved_at, created_at)) = ?',
                [(int) $filters['year']]
            );
        }
        if (!empty($filters['status'])) {
            $query->whereRaw('LOWER(TRIM(status)) = ?', [$filters['status']]);
        }
        if (!empty($filters['method'])) {
            $query->whereRaw('LOWER(TRIM(method)) = ?', [$filters['method']]);
        }
        if (!empty($filters['search'])) {
            $term = trim($filters['search']);
            $query->where(function ($q) use ($term) {
                $q->whereHas('student', function ($studentQuery) use ($term) {
                    $studentQuery->where('name', 'like', '%' . $term . '%')
                        ->orWhere('email', 'like', '%' . $term . '%')
                        ->orWhere('contact', 'like', '%' . $term . '%');
                })
                ->orWhere('account_number', 'like', '%' . $term . '%')
                ->orWhere('payment_number', 'like', '%' . $term . '%')
                ->orWhere('transaction_id', 'like', '%' . $term . '%');

                if (ctype_digit($term)) {
                    $q->orWhere('id', (int) $term)
                      ->orWhere('student_id', (int) $term);
                }
            });
        }

        return $query;
    }

    private function validatedFilters(Request $request): array
    {
        $data = $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected'])],
            'method' => ['nullable', Rule::in(['bkash', 'rocket', 'nagad'])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        if (isset($data['search'])) $data['search'] = trim($data['search']);
        return $data;
    }

    public function index(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $query = $this->filteredQuery($filters);
        $withdraws = (clone $query)->latest('id')->paginate(25)->withQueryString();

        $summary = [
            'requests' => (clone $query)->count(),
            'pending' => (clone $query)->whereRaw('LOWER(TRIM(status)) = ?', ['pending'])->count(),
            'approved' => (clone $query)->whereRaw('LOWER(TRIM(status)) = ?', ['approved'])->count(),
            'total_amount' => (float) (clone $query)->whereRaw('LOWER(TRIM(status)) = ?', ['approved'])->sum('amount'),
        ];

        // Keep the Year dropdown aligned with the same effective report date.
        $years = WithdrawRequest::query()
            ->selectRaw('YEAR(COALESCE(approved_at, created_at)) as year')
            ->whereNotNull('created_at')->distinct()->orderByDesc('year')
            ->pluck('year')->filter()->values();

        $months = [
            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
        ];

        return view('admin.withdraw.index', compact('withdraws', 'filters', 'summary', 'years', 'months'));
    }

    public function printReport(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $withdraws = $this->filteredQuery($filters)->latest('id')->get();
        $totalAmount = (float) $withdraws->filter(function ($withdraw) {
            return strtolower(trim((string) $withdraw->status)) === 'approved';
        })->sum('amount');

        return view('admin.withdraw.print', compact('withdraws', 'filters', 'totalAmount'));
    }

    public function approve(Request $request, $id)
    {
        $data = $request->validate([
            'payment_number' => ['required', 'string', 'max:50'],
            'transaction_id' => ['required', 'string', 'max:100'],
        ]);

        $admin = $request->user();
        if (!$admin) abort(403);

        try {
            DB::transaction(function () use ($id, $data, $admin) {
                $withdraw = WithdrawRequest::whereKey($id)->lockForUpdate()->firstOrFail();
                if (strtolower(trim((string) $withdraw->status)) !== 'pending') {
                    throw new \RuntimeException('This withdrawal request has already been processed.');
                }

                $student = Student::whereKey($withdraw->student_id)->lockForUpdate()->first();
                if (!$student || (float) $student->referral_balance < (float) $withdraw->amount) {
                    throw new \RuntimeException('Insufficient student balance. Withdrawal was not approved.');
                }

                $student->referral_balance = (float) $student->referral_balance - (float) $withdraw->amount;
                $student->save();

                $withdraw->payment_number = trim($data['payment_number']);
                $withdraw->transaction_id = trim($data['transaction_id']);
                $withdraw->approved_by = $admin->name ?: $admin->email;
                $withdraw->approved_at = now();
                $withdraw->status = 'approved';
                $withdraw->save();
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Withdrawal approved. Payment number, transaction ID, approver and approval date/time have been saved.');
    }

    public function updatePaymentDetails(Request $request, $id)
    {
        $data = $request->validate([
            'payment_number' => ['required', 'string', 'max:50'],
            'transaction_id' => ['required', 'string', 'max:100'],
        ]);

        $withdraw = WithdrawRequest::findOrFail($id);
        if (strtolower(trim((string) $withdraw->status)) !== 'approved') {
            return back()->with('error', 'Payment details can only be updated for approved withdrawals.');
        }

        $admin = $request->user();
        if (!$admin) abort(403);

        $withdraw->payment_number = trim($data['payment_number']);
        $withdraw->transaction_id = trim($data['transaction_id']);
        if (empty($withdraw->approved_by)) $withdraw->approved_by = $admin->name ?: $admin->email;
        if (empty($withdraw->approved_at)) $withdraw->approved_at = now();
        $withdraw->save();

        return back()->with('success', 'Payment number and Transaction ID saved successfully.');
    }

    public function reject($id)
    {
        $withdraw = WithdrawRequest::findOrFail($id);
        if (strtolower(trim((string) $withdraw->status)) !== 'pending') {
            return back()->with('error', 'This withdrawal request has already been processed.');
        }

        $withdraw->status = 'rejected';
        $withdraw->save();
        return back()->with('success', 'Withdraw rejected.');
    }
}
