<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CircularMonitorSetting extends Model
{
    protected $table = 'circular_monitor_settings';
    protected $fillable = ['mode', 'auto_exam_admit', 'auto_viva_result', 'notify_admin'];
    protected $casts = [
        'auto_exam_admit' => 'boolean',
        'auto_viva_result' => 'boolean',
        'notify_admin' => 'boolean',
    ];

    public static function current(): self
    {
        return static::firstOrCreate(['id' => 1], [
            'mode' => 'verified',
            'auto_exam_admit' => true,
            'auto_viva_result' => true,
            'notify_admin' => true,
        ]);
    }
}
