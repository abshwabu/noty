<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminAuditLog extends Model
{
    protected $guarded = [];
    protected $casts = ['metadata' => 'array'];
}
