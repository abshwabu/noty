<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Device extends Model { protected $guarded = []; protected $casts = ['last_seen_at'=>'datetime','revoked_at'=>'datetime']; }
