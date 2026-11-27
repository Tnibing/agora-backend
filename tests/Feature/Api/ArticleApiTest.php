<?php

namespace Tests\Feature\Api;

use App\Enums\RoleEnum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_responses_never_contain_emails(): void
    {
        $author = $this->makeUser(RoleEnum::EDITOR, ['email' => 'editor@secret.test']);
        $commenter = $this->makeUser(RoleEnum::USER, ['email' => 'reader@secret.test']);
        $article = $this->makeArticle($author);
        $article->tags()->attach($this->makeTag());
        $this->makeComment($article, $commenter);

        foreach (['/api/articles/main', "/api/articles/{$article->id}", '/api/articles/category/Deportes'] as $url) {
            $response = $this->getJson($url)->assertOk();

            $this->assertStringNotContainsString('secret.test', $response->getContent(), $url);
            $this->assertStringNotContainsString('"role"', $response->getContent(), $url);
        }
    }

    public function test_article_html_is_sanitized_when_saved(): void
    {
        $article = $this->makeArticle(null, [
            'content' => '<p onclick="steal()">Hola</p><script>alert(1)</script><img src="x" onerror="alert(1)"><a href="javascript:alert(1)">x</a>',
        ]);

        $stored = $article->fresh()->content;

        $this->assertStringContainsString('Hola', $stored);
        $this->assertStringNotContainsString('<script', $stored);
        $this->assertStringNotContainsString('onclick', $stored);
        $this->assertStringNotContainsString('onerror', $stored);
        $this->assertStringNotContainsString('javascript:', $stored);
    }

    public function test_html_already_in_the_database_is_sanitized_on_output(): void
    {
        $article = $this->makeArticle();
        // Simulate an article saved before sanitizing existed.
        \DB::table('articles')->where('id', $article->id)->update(['content' => '<p>Ok</p><script>alert(1)</script>']);

        $content = $this->getJson("/api/articles/{$article->id}")->assertOk()->json('article.content');

        $this->assertStringContainsString('Ok', $content);
        $this->assertStringNotContainsString('<script', $content);
    }

    public function test_articles_survive_when_their_author_is_deleted(): void
    {
        $author = $this->makeUser(RoleEnum::EDITOR);
        $article = $this->makeArticle($author);

        $author->delete();

        $this->getJson("/api/articles/{$article->id}")
            ->assertOk()
            ->assertJsonPath('article.user', null);
    }

    public function test_category_filter_is_an_exact_match(): void
    {
        $sports = $this->makeTag('Deportes', '#111111');
        $this->makeArticle()->tags()->attach($sports);

        $this->getJson('/api/articles/category/Deportes')->assertOk()->assertJsonCount(1, 'articles');
        $this->getJson('/api/articles/category/%25')->assertOk()->assertJsonCount(0, 'articles');
    }

    public function test_images_are_null_when_missing(): void
    {
        $article = $this->makeArticle();

        $this->getJson("/api/articles/{$article->id}")
            ->assertOk()
            ->assertJsonPath('article.mainImage', null)
            ->assertJsonPath('article.descriptionImage', null);
    }
}
