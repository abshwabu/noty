<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DownloadEvent extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected function casts(): array { return ['created_at' => 'datetime']; }
    public function release() { return $this->belongsTo(Release::class); }
}
