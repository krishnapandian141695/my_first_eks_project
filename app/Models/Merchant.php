<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Merchant extends Model
{
    use SoftDeletes;
    protected $fillable = ['name'];

    public function plans(): HasMany { return $this->hasMany(Plan::class); }
    public function customers(): HasMany { return $this->hasMany(Customer::class); }
}
