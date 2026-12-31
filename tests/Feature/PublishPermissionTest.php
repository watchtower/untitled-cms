<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Page;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * pages.publish is checked whenever a page goes live or is taken down,
 * by hand (PageController) and through the AI assistant (AiActionController).
 */
class PublishPermissionTest extends TestCase
{
    use RefreshDatabase;

    protected User $editor;

    protected User $publisher;

    protected function setUp(): void
    {
        parent::setUp();

        User::truncate();
        Role::truncate();
        Page::truncate();
        ActivityLog::truncate();

        $this->editor = $this->userWithPermissions('editor', ['pages.view', 'pages.create', 'pages.edit']);
        $this->publisher = $this->userWithPermissions('publisher', ['pages.view', 'pages.create', 'pages.edit', 'pages.publish']);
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

    private function pagePayload(Page $page, string $status): array
    {
        return [
            'title' => $page->title,
            'slug' => $page->slug,
            'content' => '<p>Edited</p>',
            'status' => $status,
        ];
    }

    // ─── Policy ────────────────────────────────────────────────────────────────

    public function test_publish_ability_follows_the_permission(): void
    {
        $page = Page::factory()->create();

        $this->assertFalse($this->editor->can('publish', $page));
        $this->assertFalse($this->editor->can('publish', Page::class));
        $this->assertTrue($this->publisher->can('publish', $page));
        $this->assertTrue($this->publisher->can('publish', Page::class));
    }

    public function test_admin_role_can_publish_without_the_permission(): void
    {
        $admin = $this->userWithPermissions('admin', ['pages.view']);

        $this->assertTrue($admin->can('publish', Page::class));
    }

    // ─── Manual page saves ─────────────────────────────────────────────────────

    public function test_editor_without_publish_cannot_create_a_published_page(): void
    {
        $response = $this->actingAs($this->editor)->post('/admin/pages', [
            'title' => 'Launch',
            'slug' => 'launch',
            'content' => '<p>Hi</p>',
            'status' => 'published',
        ]);

        $response->assertForbidden();
        $this->assertFalse(Page::where('slug', 'launch')->exists());
    }

    public function test_editor_without_publish_can_create_a_draft(): void
    {
        $response = $this->actingAs($this->editor)->post('/admin/pages', [
            'title' => 'Launch',
            'slug' => 'launch',
            'content' => '<p>Hi</p>',
            'status' => 'draft',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect('/admin/pages');
        $this->assertSame('draft', Page::where('slug', 'launch')->first()->status);
    }

    public function test_editor_without_publish_cannot_publish_a_draft(): void
    {
        $page = Page::factory()->create(['status' => 'draft']);

        $this->actingAs($this->editor)
            ->put('/admin/pages/'.$page->id, $this->pagePayload($page, 'published'))
            ->assertForbidden();

        $this->assertSame('draft', $page->fresh()->status);
    }

    public function test_editor_without_publish_cannot_unpublish_a_live_page(): void
    {
        $page = Page::factory()->published()->create();

        $this->actingAs($this->editor)
            ->put('/admin/pages/'.$page->id, $this->pagePayload($page, 'draft'))
            ->assertForbidden();

        $this->assertSame('published', $page->fresh()->status);
    }

    public function test_editor_without_publish_can_still_edit_a_live_page(): void
    {
        $page = Page::factory()->published()->create();

        $this->actingAs($this->editor)
            ->put('/admin/pages/'.$page->id, $this->pagePayload($page, 'published'))
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/pages');

        $fresh = $page->fresh();
        $this->assertSame('published', $fresh->status);
        $this->assertSame('<p>Edited</p>', $fresh->content);
    }

    public function test_publisher_can_publish_a_draft(): void
    {
        $page = Page::factory()->create(['status' => 'draft']);

        $this->actingAs($this->publisher)
            ->put('/admin/pages/'.$page->id, $this->pagePayload($page, 'published'))
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/pages');

        $fresh = $page->fresh();
        $this->assertSame('published', $fresh->status);
        $this->assertNotNull($fresh->published_at);
    }

    // ─── AI assistant ──────────────────────────────────────────────────────────

    private function executeStatus(User $user, Page $page, string $status)
    {
        return $this->actingAs($user)->postJson('/admin/ai/actions/execute', [
            'proposal' => [
                'action' => 'update_page_status',
                'resolved_id' => (string) $page->id,
                'params' => ['status' => $status],
            ],
        ]);
    }

    public function test_ai_cannot_publish_for_an_editor_without_publish(): void
    {
        $page = Page::factory()->create(['status' => 'draft']);

        $this->executeStatus($this->editor, $page, 'published')->assertForbidden();

        $this->assertSame('draft', $page->fresh()->status);
    }

    public function test_ai_cannot_unpublish_for_an_editor_without_publish(): void
    {
        $page = Page::factory()->published()->create();

        $this->executeStatus($this->editor, $page, 'draft')->assertForbidden();

        $this->assertSame('published', $page->fresh()->status);
    }

    public function test_ai_publish_sets_published_at(): void
    {
        $page = Page::factory()->create(['status' => 'draft', 'published_at' => null]);

        $this->executeStatus($this->publisher, $page, 'published')->assertOk();

        $fresh = $page->fresh();
        $this->assertSame('published', $fresh->status);
        $this->assertNotNull($fresh->published_at);
    }

    public function test_ai_rejects_an_unknown_page_status(): void
    {
        $page = Page::factory()->create(['status' => 'draft']);

        $this->executeStatus($this->publisher, $page, 'archived')->assertStatus(422);

        $this->assertSame('draft', $page->fresh()->status);
    }

    public function test_ai_update_page_cannot_change_status(): void
    {
        $page = Page::factory()->create(['status' => 'draft']);

        $this->actingAs($this->editor)->postJson('/admin/ai/actions/execute', [
            'proposal' => [
                'action' => 'update_page',
                'resolved_id' => (string) $page->id,
                'params' => [
                    'content' => '<p>New</p>',
                    'status' => 'published',
                    'published_at' => now()->toIso8601String(),
                ],
            ],
        ])->assertOk();

        $fresh = $page->fresh();
        $this->assertSame('<p>New</p>', $fresh->content);
        $this->assertSame('draft', $fresh->status);
        $this->assertNull($fresh->published_at);
    }
}
