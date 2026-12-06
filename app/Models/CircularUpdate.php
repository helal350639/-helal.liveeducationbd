<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CircularUpdate extends Model
{
    protected $table = 'circular_updates';

    protected $fillable = [
        'circular_id', 'update_type', 'title', 'description',
        'event_date', 'published_at', 'source_url', 'pdf_url',
        'status', 'created_by',
    ];

    protected $casts = [
        'event_date' => 'date',
        'published_at' => 'date',
    ];

    public function circular()
    {
        return $this->belongsTo(Circular::class);
    }
}
