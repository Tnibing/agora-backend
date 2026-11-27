<?php

namespace App\Http\Resources;

use App\Support\ArticleHtml;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArticleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            // Cleaned again on output so articles saved before sanitizing was added are safe too.
            'description' => ArticleHtml::clean($this->description),
            'descriptionImage' => $this->article_description_image,
            'mainImage' => $this->article_main_image,
            'content' => ArticleHtml::clean($this->content),
            'created_at' => $this->created_at,

            'user' => $this->whenLoaded('user', function () {
                return $this->user ? new AuthorResource($this->user) : null;
            }),

            'tags' => $this->whenLoaded('tags', function () {
                return TagResource::collection($this->tags);
            }),

            'comments' => $this->whenLoaded('comments', function () {
                return CommentResource::collection($this->comments);
            }),
        ];
    }
}
