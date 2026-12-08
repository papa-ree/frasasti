<?php

namespace Bale\Frasasti\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AduanStatusHistory extends Model
{
    use HasUuids;

    protected $table = 'frasasti_aduan_status_histories';

    const UPDATED_AT = null;

    /**
     * UUIDv7 urut waktu: dua transisi dalam detik yang sama tetap tersusun
     * benar saat diurutkan berdasarkan id.
     */
    public function newUniqueId(): string
    {
        return (string) Str::uuid7();
    }

    protected $fillable = [
        'aduan_id',
        'from_status',
        'to_status',
        'note',
        'actor_uuid',
        'actor_name',
    ];

    protected $casts = [
        'created_at' => 'datetime:d M Y H:i',
    ];

    public function aduan(): BelongsTo
    {
        return $this->belongsTo(Aduan::class, 'aduan_id');
    }
}
