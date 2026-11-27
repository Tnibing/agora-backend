<?php

namespace App\Models;

use App\Support\ArticleHtml;
use Backpack\CRUD\app\Models\Traits\CrudTrait;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Article extends Model
{
    use CrudTrait;

    /**
     * The attributes that are mass assignable.
     *
     * user_id is deliberately not fillable: the author is always set on the
     * server (see ArticleCrudController), never taken from the request.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'description',
        'description_image_url',
        'main_image_url',
        'content',
    ];

    protected function description(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => ArticleHtml::clean($value));
    }

    protected function content(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => ArticleHtml::clean($value));
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Public URL of the description image, or null when there is none.
     */
    public function getArticleDescriptionImageAttribute(): ?string
    {
        return $this->description_image_url
            ? Storage::disk('public')->url($this->description_image_url)
            : null;
    }

    /**
     * Public URL of the main image, or null when there is none.
     */
    public function getArticleMainImageAttribute(): ?string
    {
        return $this->main_image_url
            ? Storage::disk('public')->url($this->main_image_url)
            : null;
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->whereNull('parent_id')->oldest();
    }
}
