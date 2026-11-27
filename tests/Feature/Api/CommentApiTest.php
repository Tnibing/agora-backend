<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_comment(): void
    {
        $article = $this->makeArticle();

        $this->postJson('/api/comments', ['article_id' => $article->id, 'content' => 'Hola'])
            ->assertUnauthorized();
    }

    public function test_user_can_comment_and_reply(): void
    {
        $user = $this->makeUser();
        $article = $this->makeArticle();

        $parentId = $this->actingAs($user, 'sanctum')
            ->postJson('/api/comments', ['article_id' => $article->id, 'content' => 'Primero'])
            ->assertCreated()->json('comment.id');

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/comments', ['article_id' => $article->id, 'content' => 'Respuesta', 'parent_id' => $parentId])
            ->assertCreated();

        $this->getJson("/api/articles/{$article->id}")
            ->assertJsonCount(1, 'article.comments')
            ->assertJsonPath('article.comments.0.replies.0.content', 'Respuesta');
    }

    public function test_reply_must_belong_to_the_same_article(): void
    {
        $user = $this->makeUser();
        $comment = $this->makeComment($this->makeArticle(), $user);
        $otherArticle = $this->makeArticle();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/comments', ['article_id' => $otherArticle->id, 'content' => 'X', 'parent_id' => $comment->id])
            ->assertUnprocessable()->assertJsonValidationErrors('parent_id');
    }

    public function test_users_can_edit_and_delete_only_their_own_comments(): void
    {
        $owner = $this->makeUser();
        $stranger = $this->makeUser();
        $comment = $this->makeComment($this->makeArticle(), $owner);

        $this->actingAs($stranger, 'sanctum')->patchJson("/api/comments/{$comment->id}", ['content' => 'Hackeado'])->assertNotFound();
        $this->actingAs($stranger, 'sanctum')->deleteJson("/api/comments/{$comment->id}")->assertNotFound();

        $this->actingAs($owner, 'sanctum')->patchJson("/api/comments/{$comment->id}", ['content' => 'Editado'])
            ->assertOk()->assertJsonPath('comment.content', 'Editado');
        $this->actingAs($owner, 'sanctum')->deleteJson("/api/comments/{$comment->id}")->assertOk();

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }
}
