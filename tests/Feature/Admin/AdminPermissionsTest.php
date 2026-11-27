<?php

namespace Tests\Feature\Admin;

use App\Enums\RoleEnum;
use App\Models\Article;
use App\Models\User;
use App\Models\UserDeleteRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private function asAdminPanelUser(User $user): static
    {
        return $this->actingAs($user, backpack_guard_name());
    }

    private function listedArticleIds(User $user): array
    {
        $response = $this->asAdminPanelUser($user)
            ->postJson('/admin/article/search', ['start' => 0, 'length' => 100])
            ->assertOk();

        // Each row ends with the action buttons, which link to /admin/article/{id}/show.
        return collect($response->json('data'))
            ->map(fn (array $row) => preg_match('#/admin/article/(\d+)/show#', end($row), $m) ? (int) $m[1] : null)
            ->filter()->values()->all();
    }

    // ---- Who gets into the panel ------------------------------------------

    public function test_regular_users_cannot_enter_the_panel(): void
    {
        $this->asAdminPanelUser($this->makeUser(RoleEnum::USER))
            ->get('/admin/article')->assertRedirect();
    }

    public function test_editors_cannot_open_admin_only_sections(): void
    {
        $editor = $this->makeUser(RoleEnum::EDITOR);
        $other = $this->makeUser();

        foreach (['/admin/user', "/admin/user/{$other->id}/edit", '/admin/tag', '/admin/user-delete-request'] as $url) {
            $this->asAdminPanelUser($editor)->get($url)->assertForbidden();
        }
    }

    public function test_editor_cannot_promote_themselves_to_admin(): void
    {
        $editor = $this->makeUser(RoleEnum::EDITOR);

        $this->asAdminPanelUser($editor)->put("/admin/user/{$editor->id}", [
            'id' => $editor->id, 'name' => $editor->name, 'email' => $editor->email, 'role' => 'admin',
        ])->assertForbidden();

        $this->assertSame('editor', $editor->fresh()->role);
    }

    public function test_editor_cannot_delete_users_through_deletion_requests(): void
    {
        $editor = $this->makeUser(RoleEnum::EDITOR);
        $victim = $this->makeUser();
        $request = UserDeleteRequest::create(['user_id' => $victim->id]);

        $this->asAdminPanelUser($editor)->delete("/admin/user-delete-request/{$request->id}")->assertForbidden();

        $this->assertModelExists($victim);
    }

    // ---- Editors and their own articles -----------------------------------

    public function test_editor_lists_only_their_own_articles(): void
    {
        $editor = $this->makeUser(RoleEnum::EDITOR);
        $mine = $this->makeArticle($editor);
        $theirs = $this->makeArticle($this->makeUser(RoleEnum::EDITOR));

        $ids = $this->listedArticleIds($editor);

        $this->assertContains($mine->id, $ids);
        $this->assertNotContains($theirs->id, $ids);
    }

    public function test_admin_lists_every_article(): void
    {
        $a = $this->makeArticle();
        $b = $this->makeArticle();

        $ids = $this->listedArticleIds($this->makeUser(RoleEnum::ADMIN));

        $this->assertContains($a->id, $ids);
        $this->assertContains($b->id, $ids);
    }

    public function test_editor_cannot_see_edit_or_delete_someone_elses_article(): void
    {
        $editor = $this->makeUser(RoleEnum::EDITOR);
        $theirs = $this->makeArticle($this->makeUser(RoleEnum::EDITOR), ['title' => 'Original']);

        $this->asAdminPanelUser($editor)->get("/admin/article/{$theirs->id}/show")->assertNotFound();
        $this->asAdminPanelUser($editor)->get("/admin/article/{$theirs->id}/edit")->assertNotFound();
        $this->asAdminPanelUser($editor)->put("/admin/article/{$theirs->id}", [
            'id' => $theirs->id, 'title' => 'Cambiado', 'description' => 'Descripción cambiada', 'content' => 'Contenido cambiado',
        ])->assertNotFound();
        // 404 or 403: either way the article is out of the editor's reach.
        $status = $this->asAdminPanelUser($editor)->delete("/admin/article/{$theirs->id}")->status();
        $this->assertContains($status, [403, 404]);

        $this->assertModelExists($theirs);
        $this->assertSame('Original', $theirs->fresh()->title);
    }

    public function test_editor_can_edit_and_delete_their_own_article(): void
    {
        $editor = $this->makeUser(RoleEnum::EDITOR);
        $mine = $this->makeArticle($editor);

        $this->asAdminPanelUser($editor)->get("/admin/article/{$mine->id}/edit")->assertOk();
        $this->asAdminPanelUser($editor)->put("/admin/article/{$mine->id}", [
            'id' => $mine->id, 'title' => 'Titular nuevo', 'description' => 'Descripción nueva', 'content' => 'Contenido nuevo',
        ])->assertRedirect();
        $this->assertSame('Titular nuevo', $mine->fresh()->title);

        $this->asAdminPanelUser($editor)->delete("/admin/article/{$mine->id}")->assertOk();
        $this->assertModelMissing($mine);
    }

    public function test_new_article_author_is_always_the_logged_in_user(): void
    {
        $editor = $this->makeUser(RoleEnum::EDITOR);
        $someoneElse = $this->makeUser(RoleEnum::ADMIN);

        $this->asAdminPanelUser($editor)->post('/admin/article', [
            'title' => 'Mi noticia',
            'description' => 'Una descripción',
            'content' => 'Un contenido',
            'user_id' => $someoneElse->id, // tampered form
        ])->assertRedirect();

        $this->assertSame($editor->id, Article::where('title', 'Mi noticia')->firstOrFail()->user_id);
    }

    public function test_editor_cannot_take_over_an_article_on_update(): void
    {
        $editor = $this->makeUser(RoleEnum::EDITOR);
        $mine = $this->makeArticle($editor);
        $admin = $this->makeUser(RoleEnum::ADMIN);

        $this->asAdminPanelUser($editor)->put("/admin/article/{$mine->id}", [
            'id' => $mine->id, 'title' => 'Otro', 'description' => 'Descripción', 'content' => 'Contenido', 'user_id' => $admin->id,
        ])->assertRedirect();

        $this->assertSame($editor->id, $mine->fresh()->user_id);
    }

    // ---- Comments ----------------------------------------------------------

    public function test_editor_moderates_only_comments_on_their_own_articles(): void
    {
        $editor = $this->makeUser(RoleEnum::EDITOR);
        $reader = $this->makeUser();
        $onMine = $this->makeComment($this->makeArticle($editor), $reader);
        $onTheirs = $this->makeComment($this->makeArticle(), $reader);

        $this->asAdminPanelUser($editor)->delete("/admin/comment/{$onTheirs->id}")->assertNotFound();
        $this->assertModelExists($onTheirs);

        $this->asAdminPanelUser($editor)->delete("/admin/comment/{$onMine->id}")->assertOk();
        $this->assertModelMissing($onMine);
    }

    // ---- Admins cannot lock themselves out --------------------------------

    public function test_admin_cannot_delete_or_demote_themselves(): void
    {
        $admin = $this->makeUser(RoleEnum::ADMIN);

        $this->asAdminPanelUser($admin)->delete("/admin/user/{$admin->id}")->assertForbidden();
        $this->asAdminPanelUser($admin)->put("/admin/user/{$admin->id}", [
            'id' => $admin->id, 'name' => $admin->name, 'email' => $admin->email, 'role' => 'user',
        ])->assertRedirect();

        $this->assertModelExists($admin);
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_admin_can_manage_other_users(): void
    {
        $admin = $this->makeUser(RoleEnum::ADMIN);
        $editor = $this->makeUser(RoleEnum::EDITOR);

        $this->asAdminPanelUser($admin)->put("/admin/user/{$editor->id}", [
            'id' => $editor->id, 'name' => $editor->name, 'email' => $editor->email, 'role' => 'user',
        ])->assertRedirect();
        $this->assertSame('user', $editor->fresh()->role);

        $this->asAdminPanelUser($admin)->delete("/admin/user/{$editor->id}")->assertOk();
        $this->assertModelMissing($editor);
    }

    public function test_approving_a_deletion_request_deletes_the_account(): void
    {
        $admin = $this->makeUser(RoleEnum::ADMIN);
        $reader = $this->makeUser();
        $reader->createToken('api-token');
        $request = UserDeleteRequest::create(['user_id' => $reader->id]);

        $this->asAdminPanelUser($admin)->delete("/admin/user-delete-request/{$request->id}")->assertOk();

        $this->assertModelMissing($reader);
        $this->assertModelMissing($request);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    // ---- There is always at least one administrator -----------------------

    public function test_the_last_admin_can_never_be_deleted_or_demoted(): void
    {
        $admin = $this->makeUser(RoleEnum::ADMIN);

        try {
            $admin->delete();
            $this->fail('The last admin was deleted');
        } catch (\App\Exceptions\LastAdminException) {
        }

        try {
            $admin->update(['role' => 'editor']);
            $this->fail('The last admin was demoted');
        } catch (\App\Exceptions\LastAdminException) {
        }

        $this->assertModelExists($admin);
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_an_admin_can_be_removed_while_another_admin_remains(): void
    {
        $admin = $this->makeUser(RoleEnum::ADMIN);
        $otherAdmin = $this->makeUser(RoleEnum::ADMIN);
        $thirdAdmin = $this->makeUser(RoleEnum::ADMIN);

        $this->asAdminPanelUser($admin)->put("/admin/user/{$otherAdmin->id}", [
            'id' => $otherAdmin->id, 'name' => $otherAdmin->name, 'email' => $otherAdmin->email, 'role' => 'editor',
        ])->assertRedirect();
        $this->assertSame('editor', $otherAdmin->fresh()->role);

        $this->asAdminPanelUser($admin)->delete("/admin/user/{$thirdAdmin->id}")->assertOk();
        $this->assertModelMissing($thirdAdmin);

        // $admin is now the only one left.
        $this->assertTrue($admin->fresh()->isLastAdmin());
    }

    public function test_admin_list_shows_borrado_for_deleted_authors(): void
    {
        $admin = $this->makeUser(RoleEnum::ADMIN);
        $editor = $this->makeUser(RoleEnum::EDITOR);
        $this->makeArticle($editor);
        $editor->delete();

        $response = $this->asAdminPanelUser($admin)
            ->postJson('/admin/article/search', ['start' => 0, 'length' => 100])
            ->assertOk();

        $this->assertStringContainsString('Borrado', $response->getContent());
    }
}
