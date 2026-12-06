<?php
namespace App\Http\Controllers;

use App\Models\WithdrawRequest;
use App\Services\Payments\LebdReferralWallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WithdrawController extends Controller
{
    public function create() {
        $student = auth('student')->user();
        abort_unless($student, 401);
        $approvedWithdrawalNotice = WithdrawRequest::query()
            ->where('student_id', $student->id)
            ->whereRaw('LOWER(status) = ?', ['approved'])
            // Do not show an approval popup until the admin has saved both payment references.
            // This keeps incomplete legacy approvals from being marked as seen by the student.
            ->whereNotNull('payment_number')
            ->where('payment_number', '<>', '')
            ->whereNotNull('transaction_id')
            ->where('transaction_id', '<>', '')
            ->whereNull('student_notified_at')
            ->orderByRaw('COALESCE(approved_at, updated_at, created_at) DESC')
            ->latest('id')
            ->first();

        return view('student-panel.withdraw', compact('student', 'approvedWithdrawalNotice'));
    }

    public function markNoticeSeen(Request $request, $id)
    {
        $student = auth('student')->user();
        abort_unless($student, 401);

        $withdrawal = WithdrawRequest::query()
            ->whereKey($id)
            ->where('student_id', $student->id)
            ->whereRaw('LOWER(status) = ?', ['approved'])
            ->firstOrFail();

        if (empty($withdrawal->student_notified_at)) {
            $withdrawal->student_notified_at = now();
            $withdrawal->save();
        }

        return redirect()->route('student.withdraw')->with('success_notice_seen', true);
    }

    public function store(Request $request, LebdReferralWallet $wallet) {
        $data = $request->validate([
            'amount' => 'required|numeric|min:1',
            'method' => 'required',
            'account_name' => 'nullable|string|max:255',
            'account_number' => 'required|string|max:255',
        ]);
        $id = auth('student')->id();
        abort_unless($id, 401);
        DB::transaction(function () use ($data, $id, $wallet) {
            $student = DB::table('students')->where('id', $id)->lockForUpdate()->first();
            abort_unless($student, 401);
            if ($wallet->paisa($data['amount']) > $wallet->availableForLockedStudent($student)) {
                throw ValidationException::withMessages(['amount' => 'Insufficient available balance.']);
            }
            WithdrawRequest::create([
                'student_id' => $id, 'amount' => $data['amount'],
                'method' => $data['method'], 'account_name' => $data['account_name'] ?? null,
                'account_number' => $data['account_number'], 'status' => 'pending',
            ]);
        }, 3);
        return back()->with('success', 'Withdraw request submitted successfully');
    }
}
