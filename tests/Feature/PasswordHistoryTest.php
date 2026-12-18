<?php

namespace Tests\Feature;

use App\Models\PasswordHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PasswordHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake([
            'api.pwnedpasswords.com/*' => Http::response(''),
        ]);
    }

    public function test_authenticated_user_can_change_password_and_the_new_hash_is_recorded(): void
    {
        $user = User::factory()->create([
            'password' => 'CurrentPassword123!',
        ]);

        $this->actingAs($user)
            ->put(route('account.password.update'), [
                'current_password' => 'CurrentPassword123!',
                'password' => 'NewPassword123!A',
                'password_confirmation' => 'NewPassword123!A',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertTrue(Hash::check('NewPassword123!A', $user->password));
        $this->assertDatabaseHas('password_histories', [
            'user_id' => $user->id,
            'password_hash' => $user->password,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $user->id,
            'event' => 'auth.password_changed',
        ]);
    }

    public function test_user_cannot_reuse_a_password_from_the_recent_history(): void
    {
        $user = User::factory()->create([
            'password' => 'InitialPassword123!',
        ]);

        $this->actingAs($user)
            ->put(route('account.password.update'), [
                'current_password' => 'InitialPassword123!',
                'password' => 'SecondPassword123!',
                'password_confirmation' => 'SecondPassword123!',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->put(route('account.password.update'), [
            'current_password' => 'SecondPassword123!',
            'password' => 'InitialPassword123!',
            'password_confirmation' => 'InitialPassword123!',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('SecondPassword123!', $user->fresh()->password));
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $user = User::factory()->create([
            'password' => 'CurrentPassword123!',
        ]);

        $this->actingAs($user)
            ->put(route('account.password.update'), [
                'current_password' => 'WrongCurrentPassword123!',
                'password' => 'NewPassword123!A',
                'password_confirmation' => 'NewPassword123!A',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('CurrentPassword123!', $user->fresh()->password));
    }

    public function test_only_the_latest_five_password_hashes_are_retained(): void
    {
        $user = User::factory()->create([
            'password' => 'InitialPassword123!',
        ]);

        foreach (range(1, 5) as $number) {
            $user->password = "ChangedPassword{$number}A!";
            $user->save();
        }

        $history = PasswordHistory::query()
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get();

        $this->assertCount(5, $history);
        $this->assertFalse($history->contains(
            fn (PasswordHistory $entry): bool => Hash::check('InitialPassword123!', $entry->password_hash),
        ));
        $this->assertTrue($history->contains(
            fn (PasswordHistory $entry): bool => Hash::check('ChangedPassword5A!', $entry->password_hash),
        ));
    }

    public function test_password_change_page_requires_authentication(): void
    {
        $this->get(route('account.password.edit'))
            ->assertRedirect(route('login'));
    }
}
