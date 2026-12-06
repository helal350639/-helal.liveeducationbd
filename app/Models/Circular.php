<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Circular extends Model
{
  protected $fillable = [
    'type',
    'title',
    'published_at',
    'start_at',
    'end_at',
    'admit_to',
    'position',
    'fee',
    'url',
    'details',
    'status',
    'image',
    'pdf',
    'pdf_link',
  ];

  public function circularType()
  {
    return $this->belongsToMany(CircularType::class);
  }

  public function updates()
  {
    return $this->hasMany(CircularUpdate::class)->orderByDesc('published_at')->orderByDesc('id');
  }
}
