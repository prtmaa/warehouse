<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    protected $fillable = [
        "trx_date",
        "type",
        "parent_id",
        "tujuan_id",
        "do_no",
        "status",
        "posted_at",
        "posted_by",
        "notes",
        "created_by",
        "updated_by",
        "voided_by",
        "voided_at",
    ];

    protected $casts = [
        "trx_date" => "date",
        "posted_at" => "datetime",
        "voided_at" => "datetime",
    ];

    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, "parent_id");
    }

    public function tujuan(): BelongsTo
    {
        return $this->belongsTo(Tujuan::class, "tujuan_id");
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, "created_by");
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where("type", $type);
    }

    public function isDraft(): bool
    {
        return $this->status === "draft";
    }
}
