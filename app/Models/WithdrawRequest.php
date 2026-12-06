<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WithdrawRequest extends Model
{
    protected $fillable = [
        'student_id',
        'amount',
        'method',
        'account_name',
        'account_number',
        'payment_number',
        'transaction_id',
        'approved_by',
        'approved_at',
        'status'
    ];


    protected $casts = [
        'approved_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}