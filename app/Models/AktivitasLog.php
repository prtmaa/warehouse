<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AktivitasLog extends Model
{
    public const UPDATED_AT = null; // log tidak pernah diubah

    protected $table = 'aktivitas_log';

    protected $fillable = [
        'user_id', 'aksi', 'objek_tipe', 'objek_id', 'ringkasan', 'data', 'ip_address',
    ];

    protected $casts = ['data' => 'array'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
