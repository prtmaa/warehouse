<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SerialHistory extends Model
{
    public const UPDATED_AT = null; // tabel hanya punya created_at

    protected $fillable = [
        'serial_id', 'action', 'trx_date', 'transaction_id', 'reversal_of',
        'from_cs', 'from_pid', 'to_cs', 'to_pid',
        'karung', 'karung_before', 'karung_after',
        'notes', 'created_by',
    ];

    protected $casts = ['trx_date' => 'date'];

    public function serial(): BelongsTo
    {
        return $this->belongsTo(Serial::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Khusus baris 'void': kejadian yang dibatalkan. */
    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of');
    }
}
