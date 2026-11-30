<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'service_id', 'started_at', 'ends_at', 'status'];

    protected $casts = [
        'started_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    /**
     * Зв'язок M:1 — підписка належить абоненту.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Зв'язок M:1 — підписка оформлена на послугу.
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
