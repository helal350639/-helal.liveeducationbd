<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalRequest extends Model
{
    protected $table = 'admin_approval_requests';

    protected $fillable = [
        'submitted_by', 'role_name', 'route_name', 'http_method', 'request_uri',
        'payload', 'stage', 'status', 'summary', 'reviewed_by', 'editor_approved_by', 'admin_approved_by', 'rejected_by', 'review_note', 'applied_at',
    ];

    protected $dates = ['applied_at'];

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
