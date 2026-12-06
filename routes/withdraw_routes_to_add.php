<?php
// এই Route-গুলো routes/web.php-এর বিদ্যমান auth middleware group-এর ভিতরে বসাতে হবে।
// একই নামের পুরোনো Withdraw route থাকলে পুরোনো লাইনগুলো সরিয়ে তারপর এগুলো বসান।

use App\Http\Controllers\Admin\WithdrawController as AdminWithdrawController;

Route::get('withdraw-requests', [AdminWithdrawController::class, 'index'])
    ->name('admin.withdraw.index');

Route::post('withdraw-requests/{id}/approve', [AdminWithdrawController::class, 'approve'])
    ->whereNumber('id')->name('admin.withdraw.approve');

Route::post('withdraw-requests/{id}/payment-details', [AdminWithdrawController::class, 'updatePaymentDetails'])
    ->whereNumber('id')->name('admin.withdraw.update-payment-details');

Route::post('withdraw-requests/{id}/reject', [AdminWithdrawController::class, 'reject'])
    ->whereNumber('id')->name('admin.withdraw.reject');
