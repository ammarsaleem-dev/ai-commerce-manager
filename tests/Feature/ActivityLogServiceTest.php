<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class ActivityLogServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_records_actor_subject_event_properties_and_request_metadata(): void
    {
        $actor = User::factory()->create();
        $subject = User::factory()->create();

        $this->actingAs($actor)
            ->withServerVariables([
                'REMOTE_ADDR' => '192.0.2.10',
                'HTTP_USER_AGENT' => 'ActivityLogTest/1.0',
            ])
            ->get('/');

        $log = app(ActivityLogService::class)->record(
            event: 'employee.updated',
            subject: $subject,
            properties: [
                'old' => ['name' => 'Old name'],
                'new' => ['name' => 'New name'],
            ],
            description: 'Employee details updated',
        );

        $this->assertInstanceOf(ActivityLog::class, $log);
        $this->assertSame($actor->id, $log->actor_id);
        $this->assertSame('employee.updated', $log->event);
        $this->assertSame(User::class, $log->subject_type);
        $this->assertSame($subject->id, $log->subject_id);
        $this->assertSame('Old name', $log->properties['old']['name']);
        $this->assertSame('New name', $log->properties['new']['name']);
        $this->assertSame('192.0.2.10', $log->ip_address);
        $this->assertSame('ActivityLogTest/1.0', $log->user_agent);
        $this->assertNotNull($log->created_at);
        $this->assertNull($log->updated_at);
    }

    public function test_it_can_record_system_actions_without_an_actor_or_subject(): void
    {
        auth()->logout();

        $log = app(ActivityLogService::class)->record(
            event: 'system.maintenance',
            description: 'System maintenance completed',
        );

        $this->assertNull($log->actor_id);
        $this->assertNull($log->subject_type);
        $this->assertNull($log->subject_id);
        $this->assertSame('system.maintenance', $log->event);
    }

    public function test_activity_logs_cannot_be_updated_or_deleted(): void
    {
        $log = app(ActivityLogService::class)->record(
            event: 'test.created',
            description: 'Immutable log test',
        );

        try {
            $log->update(['description' => 'Changed']);
            $this->fail('Expected updating an activity log to throw.');
        } catch (LogicException $exception) {
            $this->assertSame('Activity logs are immutable.', $exception->getMessage());
        }

        try {
            $log->delete();
            $this->fail('Expected deleting an activity log to throw.');
        } catch (LogicException $exception) {
            $this->assertSame('Activity logs cannot be deleted.', $exception->getMessage());
        }
    }
}
