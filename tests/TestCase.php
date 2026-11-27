<?php

namespace Tests;

use App\Enums\RoleEnum;
use App\Models\Article;
use App\Models\Comment;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function makeUser(RoleEnum $role = RoleEnum::USER, array $attributes = []): User
    {
        return User::factory()->create(['role' => $role->value] + $attributes);
    }

    protected function makeArticle(?User $author = null, array $attributes = []): Article
    {
        $article = new Article($attributes + [
            'title' => 'Noticia ' . uniqid(),
            'description' => '<p>Descripción de prueba</p>',
            'content' => '<p>Contenido de prueba</p>',
        ]);
        $article->user_id = ($author ?? $this->makeUser(RoleEnum::EDITOR))->id;
        $article->save();

        return $article;
    }

    protected function makeTag(string $name = 'Deportes', string $color = '#112233'): Tag
    {
        return Tag::create(['name' => $name, 'color' => $color]);
    }

    protected function makeComment(Article $article, User $author, ?Comment $parent = null): Comment
    {
        return Comment::create([
            'article_id' => $article->id,
            'user_id' => $author->id,
            'parent_id' => $parent?->id,
            'content' => 'Un comentario',
        ]);
    }
}
