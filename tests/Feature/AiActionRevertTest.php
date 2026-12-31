<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Banner;
use App\Models\Page;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Undoing an AI change is authorized against the record it changed, and the AI
 * never edits or quietly restores a record that is in the trash.
 */
class AiActionRevertTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        User::truncate();
        Role::truncate();
        Page::truncate();
        Banner::truncate();
        ActivityLog::truncate();

        $this->admin = $this->userWithPermissions('admin', []);
    }

    private function userWithPermissions(string $slug, array $permissions): User
    {
        $role = Role::factory()->create([
            'slug' => $slug,
            'permissions' => $permissions,
            'backend_access' => true,
            'is_active' => true,
        ]);
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach($role);

        return $user;
    }

    /**
     * Run an AI action as the admin and return the activity log entry it wrote.
     */
    private function aiAction(array $proposal): ActivityLog
    {
        $this->actingAs($this->admin)
            ->postJson('/admin/ai/actions/execute', ['proposal' => $proposal])
            ->assertOk();

        return ActivityLog::where('is_ai_action', true)->orderBy('_id', 'desc')->firstOrFail();
    }

    private function revert(User $user, ActivityLog $log)
    {
        return $this->actingAs($user)->postJson('/admin/ai/actions/revert/'.$log->id);
    }

    // ─── Revert ────────────────────────────────────────────────────────────────

    public function test_admin_can_revert_an_ai_page_update(): void
    {
        $page = Page::factory()->create(['content' => '<p>Original</p>']);
        $log = $this->aiAction([
            'action' => 'update_page',
            'resolved_id' => (string) $page->id,
            'params' => ['content' => '<p>AI version</p>'],
        ]);

        $this->revert($this->admin, $log)
            ->assertOk()
            ->assertJsonPath('result.action_type', 'reverted');

        $this->assertSame('<p>Original</p>', $page->fresh()->content);
    }

    public function test_page_editor_can_revert_an_ai_page_update(): void
    {
        $editor = $this->userWithPermissions('editor', ['pages.view', 'pages.edit']);
        $page = Page::factory()->create(['content' => '<p>Original</p>']);
        $log = $this->aiAction([
            'action' => 'update_page',
            'resolved_id' => (string) $page->id,
            'params' => ['content' => '<p>AI version</p>'],
        ]);

        $this->revert($editor, $log)->assertOk();

        $this->assertSame('<p>Original</p>', $page->fresh()->content);
    }

    public function test_user_without_edit_rights_cannot_revert(): void
    {
        $viewer = $this->userWithPermissions('viewer', ['pages.view']);
        $page = Page::factory()->create(['content' => '<p>Original</p>']);
        $log = $this->aiAction([
            'action' => 'update_page',
            'resolved_id' => (string) $page->id,
            'params' => ['content' => '<p>AI version</p>'],
        ]);

        $this->revert($viewer, $log)->assertForbidden();

        $this->assertSame('<p>AI version</p>', $page->fresh()->content);
    }

    public function test_page_editor_cannot_revert_an_ai_banner_change(): void
    {
        $editor = $this->userWithPermissions('editor', ['pages.view', 'pages.edit']);
        $banner = Banner::factory()->create(['title' => 'Summer sale']);
        $log = $this->aiAction([
            'action' => 'update_banner',
            'resolved_id' => (string) $banner->id,
            'params' => ['title' => 'Winter sale'],
        ]);

        $this->revert($editor, $log)->assertForbidden();

        $this->assertSame('Winter sale', $banner->fresh()->title);
    }

    public function test_banner_editor_can_revert_an_ai_banner_change(): void
    {
        $bannerEditor = $this->userWithPermissions('banner-editor', ['banners.view', 'banners.edit']);
        $banner = Banner::factory()->create(['title' => 'Summer sale']);
        $log = $this->aiAction([
            'action' => 'update_banner',
            'resolved_id' => (string) $banner->id,
            'params' => ['title' => 'Winter sale'],
        ]);

        $this->revert($bannerEditor, $log)->assertOk();

        $this->assertSame('Summer sale', $banner->fresh()->title);
    }

    public function test_undoing_an_ai_create_needs_delete_rights(): void
    {
        $editor = $this->userWithPermissions('editor', ['pages.view', 'pages.edit']);
        $log = $this->aiAction([
            'action' => 'create_page',
            'params' => ['title' => 'AI draft', 'content' => '<p>Draft</p>'],
        ]);

        $this->revert($editor, $log)->assertForbidden();
        $this->assertTrue(Page::where('title', 'AI draft')->exists());

        $deleter = $this->userWithPermissions('deleter', ['pages.view', 'pages.edit', 'pages.delete']);
        $this->revert($deleter, $log)
            ->assertOk()
            ->assertJsonPath('result.action_type', 'deleted');
        $this->assertFalse(Page::where('title', 'AI draft')->exists());
    }

    public function test_undoing_an_ai_publish_needs_publish_rights(): void
    {
        $editor = $this->userWithPermissions('editor', ['pages.view', 'pages.edit']);
        $page = Page::factory()->create(['status' => 'draft', 'published_at' => null]);
        $log = $this->aiAction([
            'action' => 'update_page_status',
            'resolved_id' => (string) $page->id,
            'params' => ['status' => 'published'],
        ]);

        $this->revert($editor, $log)->assertForbidden();
        $this->assertSame('published', $page->fresh()->status);

        $publisher = $this->userWithPermissions('publisher', ['pages.view', 'pages.edit', 'pages.publish']);
        $this->revert($publisher, $log)->assertOk();

        $fresh = $page->fresh();
        $this->assertSame('draft', $fresh->status);
        $this->assertNull($fresh->published_at);
    }

    public function test_revert_of_an_unknown_log_returns_an_error(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/admin/ai/actions/revert/000000000000000000000000')
            ->assertStatus(422);
    }

    // ─── Trashed records ───────────────────────────────────────────────────────

    public function test_ai_does_not_resolve_a_trashed_page(): void
    {
        $page = Page::factory()->create(['title' => 'Old promo']);
        $page->delete();

        $response = $this->actingAs($this->admin)->postJson('/admin/ai/actions/resolve', [
            'action_json' => [
                'action' => 'update_page',
                'params' => ['title' => 'Old promo', 'content' => '<p>New</p>'],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('proposal', null);

        $this->assertTrue(Page::withTrashed()->find($page->id)->trashed());
    }

    public function test_ai_does_not_restore_a_trashed_page_on_execute(): void
    {
        $page = Page::factory()->create(['title' => 'Old promo', 'content' => '<p>Old</p>']);
        $page->delete();

        $this->actingAs($this->admin)->postJson('/admin/ai/actions/execute', [
            'proposal' => [
                'action' => 'update_page',
                'resolved_id' => (string) $page->id,
                'params' => ['content' => '<p>New</p>'],
            ],
        ])->assertStatus(422);

        $trashed = Page::withTrashed()->find($page->id);
        $this->assertTrue($trashed->trashed());
        $this->assertSame('<p>Old</p>', $trashed->content);
    }
}
