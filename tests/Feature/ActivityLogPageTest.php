<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogPageTest extends TestCase
{
    use RefreshDatabase;

    private function userWithActivityLogPermission(): User
    {
        $user = User::factory()->create();
        $permission = Permission::firstOrCreate(
            ['name' => 'activity_logs.view'],
            ['module' => 'activity_logs', 'action' => 'view'],
        );

        $user->directPermissions()->attach($permission, ['effect' => 'allow']);

        return $user;
    }

    public function test_activity_log_page_requires_view_permission(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('activity-logs.index'))
            ->assertForbidden();
    }

    public function test_authorized_user_can_view_activity_logs_and_summary(): void
    {
        $actor = $this->userWithActivityLogPermission();

        ActivityLog::create([
            'actor_id' => $actor->id,
            'event' => 'employee.updated',
            'description' => 'Employee account details updated.',
            'properties' => ['old' => ['name' => 'Old'], 'new' => ['name' => 'New']],
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);

        $this->actingAs($actor)
            ->get(route('activity-logs.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('activity-logs/index')
                ->has('logs.data', 1)
                ->where('logs.data.0.event', 'employee.updated')
                ->where('logs.data.0.properties.new.name', 'New')
                ->where('summary.total', 1)
                ->where('summary.today', 1)
            );
    }

    public function test_activity_logs_can_be_filtered_by_event_and_actor(): void
    {
        $actor = $this->userWithActivityLogPermission();
        $other = User::factory()->create();

        ActivityLog::create([
            'actor_id' => $actor->id,
            'event' => 'employee.updated',
            'created_at' => now(),
        ]);
        ActivityLog::create([
            'actor_id' => $other->id,
            'event' => 'employee.deactivated',
            'created_at' => now(),
        ]);

        $this->actingAs($actor)
            ->get(route('activity-logs.index', [
                'event' => 'employee.updated',
                'actor_id' => $actor->id,
            ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('logs.data', 1)
                ->where('logs.data.0.event', 'employee.updated')
                ->where('logs.data.0.actor.id', $actor->id)
            );
    }

    public function test_activity_log_page_validates_date_range(): void
    {
        $actor = $this->userWithActivityLogPermission();

        $this->actingAs($actor)
            ->get(route('activity-logs.index', [
                'date_from' => '2026-12-20',
                'date_to' => '2026-12-10',
            ]))
            ->assertSessionHasErrors('date_to');
    }
}
