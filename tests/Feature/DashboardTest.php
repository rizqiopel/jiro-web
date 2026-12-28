<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Entry;
use App\Models\Media;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_public_welcome_page_renders(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
    }

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard(): void
    {
        $user = User::factory()->create();
        $this->seed(RolesAndPermissionsSeeder::class);
        $user->assignRole('Viewer');
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_admin_receives_live_content_user_and_activity_summaries(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');
        User::factory()->unverified()->create(['is_active' => true]);
        User::factory()->create(['is_active' => false]);

        $posts = Entry::factory()->count(3)->create(['status' => Entry::STATUS_PUBLISHED, 'author_id' => $admin->id]);
        Entry::factory()->draft()->count(2)->create(['author_id' => $admin->id]);
        Entry::factory()->page()->create(['status' => Entry::STATUS_PUBLISHED, 'author_id' => $admin->id]);
        Media::factory()->count(2)->create(['uploaded_by' => $admin->id]);

        $newest = $posts->firstOrFail();
        $newest->forceFill(['updated_at' => now()->addMinute()])->save();

        foreach (range(1, 6) as $index) {
            ActivityLog::factory()->create([
                'actor_id' => $index === 6 ? null : $admin->id,
                'event' => 'entry.updated',
                'subject_type' => 'entry',
                'subject_id' => $newest->id,
                'changed_fields' => ['title'],
            ]);
        }

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('contentSummary.posts.total', 5)
                ->where('contentSummary.posts.published', 3)
                ->where('contentSummary.posts.draft', 2)
                ->where('contentSummary.pages.total', 1)
                ->where('contentSummary.media_count', 2)
                ->has('contentSummary.recent', 5)
                ->where('contentSummary.recent.0.id', $newest->id)
                ->where('userSummary.total', 3)
                ->where('userSummary.active', 2)
                ->where('userSummary.inactive', 1)
                ->where('userSummary.unverified', 1)
                ->has('recentActivities', 5)
                ->where('recentActivities.0.actor', null)
                ->missing('recentActivities.0.changed_fields')
                ->has('recentActivities.1.actor', fn (Assert $actor) => $actor
                    ->where('id', $admin->id)
                    ->where('name', $admin->name)
                    ->etc())
            );
    }

    public function test_viewer_and_editor_only_receive_permitted_summaries(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        Entry::factory()->create(['status' => Entry::STATUS_PUBLISHED]);
        ActivityLog::factory()->create();

        foreach (['Viewer', 'Editor'] as $role) {
            $user = User::factory()->create();
            $user->assignRole($role);

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('dashboard')
                    ->where('contentSummary.posts.total', 1)
                    ->where('userSummary', null)
                    ->where('recentActivities', null)
                );
        }
    }

    public function test_dashboard_only_permission_omits_module_summaries(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->givePermissionTo('dashboard.view');

        Entry::factory()->create();
        ActivityLog::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('contentSummary', null)
                ->where('userSummary', null)
                ->where('recentActivities', null)
            );
    }
}
