<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

class BalanceApprovalController extends Controller
{
    public function index()
    {
        return view('admin.balance.approvals.index');
    }

    public function settings()
    {
        return view('admin.balance.approvals.settings');
    }
}
