<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_available_to_guests(): void
    {
        $this->get(route('login'))->assertOk();
    }

    public function test_guest_is_redirected_to_login_from_administration_pages(): void
    {
        $routes = [
            'dashboard',
            'products.index',
            'suppliers.index',
            'categories.index',
            'customers.index',
            'delivery-companies.index',
            'delivery-rates.index',
            'orders.index',
        ];

        foreach ($routes as $routeName) {
            $this->get(route($routeName))
                ->assertRedirect(route('login'));
        }
    }

    public function test_authenticated_user_can_access_administration_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();

        $this->get(route('products.index'))
            ->assertOk();
    }

    public function test_guest_cannot_logout(): void
    {
        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_user_can_login_with_username_and_password(): void
    {
        $user = User::factory()->create([
            'username' => 'store_admin',
            'password' => 'secret-password',
        ]);

        $this->post(route('login.store'), [
            'username' => 'store_admin',
            'password' => 'secret-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $user->id,
            'event' => 'auth.login_succeeded',
            'subject_type' => $user->getMorphClass(),
            'subject_id' => $user->id,
        ]);
        $this->assertSame(0, $user->fresh()->failed_login_attempts);
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->create([
            'username' => 'inactive_user',
            'password' => 'secret-password',
            'is_active' => false,
        ]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'username' => 'inactive_user',
                'password' => 'secret-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_expired_user_cannot_login(): void
    {
        User::factory()->create([
            'username' => 'expired_user',
            'password' => 'secret-password',
            'expires_at' => now()->subMinute(),
        ]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'username' => 'expired_user',
                'password' => 'secret-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_user_with_future_expiration_can_login(): void
    {
        $user = User::factory()->create([
            'username' => 'valid_until_future',
            'password' => 'secret-password',
            'expires_at' => now()->addDay(),
        ]);

        $this->post(route('login.store'), [
            'username' => 'valid_until_future',
            'password' => 'secret-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_session_id_is_regenerated_after_login(): void
    {
        User::factory()->create([
            'username' => 'store_admin',
            'password' => 'secret-password',
        ]);

        $oldSessionId = $this->app['session']->driver()->getId();

        $this->post(route('login.store'), [
            'username' => 'store_admin',
            'password' => 'secret-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertNotSame($oldSessionId, $this->app['session']->driver()->getId());
    }

    public function test_invalid_credentials_are_rejected_and_logged_without_password(): void
    {
        $user = User::factory()->create([
            'username' => 'store_admin',
            'password' => 'secret-password',
        ]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'username' => 'store_admin',
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
        $this->assertSame(1, $user->fresh()->failed_login_attempts);
        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => null,
            'event' => 'auth.login_failed',
        ]);
        $failedLog = ActivityLog::where('event', 'auth.login_failed')->firstOrFail();
        $this->assertSame('store_admin', $failedLog->properties['username']);
        $this->assertArrayNotHasKey('password', $failedLog->properties);
    }

    public function test_account_is_locked_for_fifteen_minutes_after_six_failed_attempts(): void
    {
        $user = User::factory()->create([
            'username' => 'store_admin',
            'password' => 'secret-password',
        ]);

        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->from(route('login'))
                ->post(route('login.store'), [
                    'username' => 'store_admin',
                    'password' => 'wrong-password',
                ])->assertRedirect(route('login'));
        }

        $user->refresh();

        $this->assertSame(6, $user->failed_login_attempts);
        $this->assertNotNull($user->locked_until);
        $this->assertSame(now()->addMinutes(15)->format('Y-m-d H:i:s'), $user->locked_until->format('Y-m-d H:i:s'));

        // A correct password is still rejected while the account lock is active.
        $this->travel(61)->seconds();

        $this->from(route('login'))
            ->post(route('login.store'), [
                'username' => 'store_admin',
                'password' => 'secret-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_account_can_login_after_the_fifteen_minute_lock_expires(): void
    {
        $user = User::factory()->create([
            'username' => 'store_admin',
            'password' => 'secret-password',
        ]);

        $user->forceFill([
            'failed_login_attempts' => 6,
            'locked_until' => now()->addMinutes(15),
        ])->save();

        $this->travel(16)->minutes();

        $this->post(route('login.store'), [
            'username' => 'store_admin',
            'password' => 'secret-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, $user->fresh()->failed_login_attempts);
        $this->assertNull($user->fresh()->locked_until);
    }

    public function test_successful_login_resets_previous_failed_attempts(): void
    {
        $user = User::factory()->create([
            'username' => 'store_admin',
            'password' => 'secret-password',
            'failed_login_attempts' => 3,
        ]);

        $this->post(route('login.store'), [
            'username' => 'store_admin',
            'password' => 'secret-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame(0, $user->fresh()->failed_login_attempts);
        $this->assertNull($user->fresh()->locked_until);
    }

    public function test_login_is_rate_limited_after_six_attempts(): void
    {
        User::factory()->create([
            'username' => 'rate_limited_user',
            'password' => 'secret-password',
        ]);

        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->from(route('login'))
                ->post(route('login.store'), [
                    'username' => 'rate_limited_user',
                    'password' => 'wrong-password',
                ])->assertRedirect(route('login'));
        }

        $this->from(route('login'))
            ->post(route('login.store'), [
                'username' => 'rate_limited_user',
                'password' => 'wrong-password',
            ])->assertTooManyRequests();

        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_session_id_is_regenerated_after_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $oldSessionId = $this->app['session']->driver()->getId();

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertNotSame($oldSessionId, $this->app['session']->driver()->getId());
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $user->id,
            'event' => 'auth.logout',
            'subject_type' => $user->getMorphClass(),
            'subject_id' => $user->id,
        ]);
    }

    public function test_inactive_authenticated_user_is_logged_out_and_cannot_access_administration(): void
    {
        $user = User::factory()->create([
            'is_active' => false,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_expired_authenticated_user_is_logged_out_and_cannot_access_administration(): void
    {
        $user = User::factory()->create([
            'expires_at' => now()->subMinute(),
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }
}
