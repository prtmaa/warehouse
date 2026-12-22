<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Serial extends Model
{
    protected $fillable = [
        "item_id",
        "serial_no",
        "cs",
        "pid",
        "karung",
        "kode_produksi",
        "status",
        "created_by",
    ];
    protected $casts = ["karung" => "integer"];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, "created_by");
    }

    public function histories(): HasMany
    {
        return $this->hasMany(SerialHistory::class)
            ->orderBy("trx_date")
            ->orderBy("id");
    }

    public function transactionItems(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function scopeInStock($query)
    {
        return $query->where("status", "in");
    }

    public function scopeOut($query)
    {
        return $query->where("status", "out");
    }
}
