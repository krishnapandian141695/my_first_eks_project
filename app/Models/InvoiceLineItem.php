<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class InvoiceLineItem extends Model
{
    use SoftDeletes;
    protected $fillable = ['description', 'quantity', 'rate_minor', 'amount_minor'];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}