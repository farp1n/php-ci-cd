<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tariff extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'monthly_fee', 'data_limit_gb', 'minutes', 'sms', 'is_archived'];

    protected $casts = [
        'monthly_fee' => 'decimal:2',
        'is_archived' => 'boolean',
    ];

    /**
     * Зв'язок M:M — послуги, сумісні з тарифом (service_tariff).
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'service_tariff')->withTimestamps();
    }

    /**
     * Зв'язок M:M — акції/матеріали, що поширюються на тариф (content_item_tariff).
     */
    public function contentItems(): BelongsToMany
    {
        return $this->belongsToMany(ContentItem::class, 'content_item_tariff')->withTimestamps();
    }
}
