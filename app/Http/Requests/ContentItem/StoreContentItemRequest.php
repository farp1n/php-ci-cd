<?php

declare(strict_types=1);

namespace App\Http\Requests\ContentItem;

use Illuminate\Foundation\Http\FormRequest;

class StoreContentItemRequest extends FormRequest
{
    /**
     * Авторизація делегується ContentItemPolicy у контролері.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'type' => ['required', 'string', 'in:news,promotion'],
            'body' => ['required', 'string', 'min:10'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'media_files' => ['nullable', 'array'],
            'media_files.*' => ['integer', 'exists:media_files,id'],
            'tariffs' => ['nullable', 'array'],
            'tariffs.*' => ['integer', 'exists:tariffs,id'],
        ];
    }
}
