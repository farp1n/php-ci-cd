<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'parent_id', 'sort_order'];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    /**
     * Батьківська категорія (ієрархія розділів).
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /**
     * Дочірні категорії.
     */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    /**
     * Зв'язок 1:M — категорія містить багато контент-матеріалів.
     */
    public function contentItems(): HasMany
    {
        return $this->hasMany(ContentItem::class);
    }
}
