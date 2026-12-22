<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Silinemeyen bakiye defteri. Hata ters kayıtla düzeltilir. */
class LedgerEntry extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['amount' => 'decimal:2', 'balance_after' => 'decimal:2'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reference()
    {
        return $this->morphTo();
    }
}
