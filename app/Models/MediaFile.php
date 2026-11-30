<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class MediaFile extends Model
{
    use HasFactory;

    protected $fillable = ['file_name', 'path', 'mime_type', 'size', 'alt_text', 'uploaded_by'];

    protected $casts = [
        'size' => 'integer',
    ];

    /**
     * Хто завантажив файл у медіабібліотеку.
     */
    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Зв'язок M:M — файл може використовуватися в кількох матеріалах.
     */
    public function contentItems(): BelongsToMany
    {
        return $this->belongsToMany(ContentItem::class, 'content_item_media')
            ->withPivot('sort_order')
            ->withTimestamps();
    }
}
