<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vault extends Model
{
    protected $guarded = [];
    public $incrementing = false;
    protected $keyType = 'string';
    protected $casts = ['e2ee' => 'boolean'];

    public function files() { return $this->hasMany(VaultFile::class); }
}
