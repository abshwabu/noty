<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class VaultFile extends Model { protected $table = 'vault_files'; protected $guarded = []; public function vault() { return $this->belongsTo(Vault::class); } }
