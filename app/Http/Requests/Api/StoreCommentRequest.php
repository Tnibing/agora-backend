<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'content' => 'required|string|max:1000',
            'article_id' => 'required|integer|exists:articles,id',
            // A reply must answer a top-level comment of the same article.
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('comments', 'id')
                    ->where('article_id', $this->input('article_id'))
                    ->whereNull('parent_id'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'content.required' => 'El comentario no puede estar vacío.',
            'content.max' => 'El comentario no puede superar los 1000 caracteres.',
            'article_id.exists' => 'La noticia no existe.',
            'parent_id.exists' => 'El comentario al que respondes no existe.',
        ];
    }
}
