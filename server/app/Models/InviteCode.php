<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class InviteCode extends Model { protected $table = 'invite_codes'; protected $guarded = []; protected $casts = ['used_at'=>'datetime','expires_at'=>'datetime']; }
