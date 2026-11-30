<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContentItemResource extends JsonResource
{
    /**
     * Контракт JSON-відповіді для контент-матеріалу.
     * whenLoaded() включає зв'язки лише якщо вони були завантажені
     * через Eager Loading — уникає N+1 запитів.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'type' => $this->type,
            'body' => $this->body,
            'status' => $this->status,
            'author_id' => $this->author_id,
            'published_at' => $this->published_at?->toISOString(),
            'views_count' => $this->views_count,
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ]),
            'author' => $this->whenLoaded('author', fn () => [
                'id' => $this->author->id,
                'name' => $this->author->name,
            ]),
            'media_files' => $this->whenLoaded('mediaFiles', fn () => $this->mediaFiles->map(fn ($f) => [
                'id' => $f->id,
                'file_name' => $f->file_name,
                'mime_type' => $f->mime_type,
            ])->values()),
            'tariffs' => $this->whenLoaded('tariffs', fn () => $this->tariffs->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'monthly_fee' => (float) $t->monthly_fee,
            ])->values()),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
