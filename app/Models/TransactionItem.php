<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TransactionItem extends Model
{
    protected $fillable = [
        'transaction_id', 'serial_id', 'cs', 'pid', 'karung', 'source_id',
        'voided_at', 'voided_by', 'void_reason', 'voided_source_id',
        'settled_at', 'settled_by',
    ];

    protected $casts = [
        'karung'    => 'integer',
        'voided_at' => 'datetime',
        'settled_at' => 'datetime',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function serial(): BelongsTo
    {
        return $this->belongsTo(Serial::class);
    }

    /** Khusus baris RETURN: baris OUT asalnya. */
    public function source(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_id');
    }

    /** Khusus baris OUT: baris RETURN-nya (maksimal satu). Return yang dibatalkan tidak dihitung. */
    public function returnItem(): HasOne
    {
        return $this->hasOne(self::class, 'source_id');
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    /** Baris yang masih berlaku (belum dibatalkan). */
    public function scopeActive($query)
    {
        return $query->whereNull($this->getTable() . '.voided_at');
    }
}
