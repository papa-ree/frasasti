<?php

namespace Bale\Frasasti\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class NotificationDestination extends Model
{
    use HasUuids;

    public const TYPE_PHONE = 'phone';

    public const TYPE_GROUP = 'group';

    public const TYPES = [self::TYPE_PHONE, self::TYPE_GROUP];

    protected $table = 'frasasti_notification_destinations';

    protected $fillable = [
        'type',
        'value',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
