<?php

declare(strict_types=1);

namespace App\Http\Requests\ContentItem;

use Illuminate\Foundation\Http\FormRequest;

class UpdateContentItemRequest extends FormRequest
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
            'title' => ['sometimes', 'string', 'min:3', 'max:255'],
            'type' => ['sometimes', 'string', 'in:news,promotion'],
            'body' => ['sometimes', 'string', 'min:10'],
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'media_files' => ['sometimes', 'array'],
            'media_files.*' => ['integer', 'exists:media_files,id'],
            'tariffs' => ['sometimes', 'array'],
            'tariffs.*' => ['integer', 'exists:tariffs,id'],
        ];
    }
}
