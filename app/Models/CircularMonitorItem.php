<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CircularMonitorItem extends Model
{
    protected $table = 'circular_monitor_items';

    protected $fillable = [
        'source_id', 'guid', 'title', 'item_url', 'summary',
        'published_at', 'review_status', 'checked_at', 'linked_circular_id',
        'circular_update_id', 'reviewed_by', 'reviewed_at', 'review_note',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'checked_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function linkedCircular()
    {
        return $this->belongsTo(Circular::class, 'linked_circular_id');
    }

    public function circularUpdate()
    {
        return $this->belongsTo(CircularUpdate::class, 'circular_update_id');
    }

    public function source()
    {
        return $this->belongsTo(CircularSource::class, 'source_id');
    }
}
