<?php

namespace App\Policies;

use App\Models\ContentItem;
use App\Models\User;

class ContentItemPolicy
{
    /**
     * Переглядати список матеріалів можуть усі (публічний каталог).
     */
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /**
     * Переглядати конкретний матеріал можуть усі.
     */
    public function view(?User $user, ContentItem $contentItem): bool
    {
        return true;
    }

    /**
     * Створювати контент-матеріали можуть лише редактори та адміністратори.
     */
    public function create(User $user): bool
    {
        return in_array($user->role?->slug, ['editor', 'administrator'], true);
    }

    /**
     * Редагувати може автор матеріалу або адміністратор.
     */
    public function update(User $user, ContentItem $contentItem): bool
    {
        return $user->role?->slug === 'administrator'
            || $contentItem->author_id === $user->id;
    }

    /**
     * Видаляти може автор матеріалу або адміністратор.
     */
    public function delete(User $user, ContentItem $contentItem): bool
    {
        return $user->role?->slug === 'administrator'
            || $contentItem->author_id === $user->id;
    }
}
