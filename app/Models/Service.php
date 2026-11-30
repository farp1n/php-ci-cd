<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Service extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'description', 'price', 'is_active'];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Зв'язок M:M — тарифи, з якими сумісна послуга (service_tariff).
     */
    public function tariffs(): BelongsToMany
    {
        return $this->belongsToMany(Tariff::class, 'service_tariff')->withTimestamps();
    }
}
