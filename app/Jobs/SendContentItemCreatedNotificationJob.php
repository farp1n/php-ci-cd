<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\ContentItem;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendContentItemCreatedNotificationJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $contentItemId,
    ) {}

    /**
     * Фонове завдання: сповіщення про новий матеріал, що очікує модерації.
     * Виконується після фіксації транзакції в БД.
     */
    public function handle(): void
    {
        $item = ContentItem::find($this->contentItemId);

        if ($item !== null) {
            Log::info('Надіслано сповіщення про новий контент-матеріал', [
                'content_item_id' => $item->id,
                'title' => $item->title,
            ]);
        }
    }
}
