<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CircularSource extends Model
{
    protected $table = 'circular_sources';

    protected $fillable = [
        'institution_name', 'website_url', 'feed_url', 'parser_type',
        'item_xpath', 'title_xpath', 'link_xpath', 'date_xpath', 'summary_xpath',
        'category', 'check_interval_minutes', 'is_active', 'last_checked_at',
        'last_status', 'last_error',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_checked_at' => 'datetime',
    ];

    public function monitorItems()
    {
        return $this->hasMany(CircularMonitorItem::class, 'source_id');
    }
}
