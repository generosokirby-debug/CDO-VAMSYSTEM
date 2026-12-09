<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ConfirmEmailChange;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ProfileAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_change_waits_for_a_signed_confirmation_sent_to_the_new_address(): void
    {
        $user = User::factory()->create([
            'email' => 'current@example.test',
            'email_verified_at' => now(),
        ]);
        Notification::fake();

        $this->actingAs($user)
            ->patch(route('profile.update'), $this->profileData($user, ['email' => 'new@example.test']))
            ->assertRedirect()
            ->assertSessionHas('status', 'Profile updated. Check your new email address to confirm the change.');

        $user->refresh();
        $this->assertSame('current@example.test', $user->email);
        $this->assertSame('new@example.test', $user->pending_email);
        $this->assertNotNull($user->email_verified_at);
        Notification::assertSentOnDemand(ConfirmEmailChange::class, function ($notification, array $channels, $notifiable): bool {
            return in_array('mail', $channels, true)
                && $notifiable->routeNotificationFor('mail') === 'new@example.test'
                && $notification->verificationUrl !== '';
        });
    }

    public function test_signed_email_confirmation_updates_the_login_email_and_marks_it_verified(): void
    {
        $user = User::factory()->create([
            'email' => 'current@example.test',
            'pending_email' => 'new@example.test',
            'email_verified_at' => null,
        ]);
        $url = URL::temporarySignedRoute(
            'profile.email.verify',
            now()->addHour(),
            ['user' => $user->id, 'hash' => sha1('new@example.test')],
        );

        $this->get($url)
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Email address updated and verified.');

        $user->refresh();
        $this->assertSame('new@example.test', $user->email);
        $this->assertNull($user->pending_email);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_expired_email_confirmation_link_is_rejected(): void
    {
        $user = User::factory()->create(['pending_email' => 'new@example.test']);
        $currentEmail = $user->email;
        $url = URL::temporarySignedRoute(
            'profile.email.verify',
            now()->subMinute(),
            ['user' => $user->id, 'hash' => sha1('new@example.test')],
        );

        $this->get($url)->assertForbidden();

        $this->assertSame($currentEmail, $user->fresh()->email);
        $this->assertSame('new@example.test', $user->fresh()->pending_email);
    }

    public function test_email_change_rejects_an_address_already_used_by_another_account(): void
    {
        $user = User::factory()->create(['email' => 'current@example.test']);
        User::factory()->create(['email' => 'taken@example.test']);
        Notification::fake();

        $this->actingAs($user)
            ->patch(route('profile.update'), $this->profileData($user, ['email' => 'taken@example.test']))
            ->assertSessionHasErrors('email');

        $this->assertSame('current@example.test', $user->fresh()->email);
        $this->assertNull($user->fresh()->pending_email);
        Notification::assertNothingSent();
    }

    public function test_password_change_requires_the_current_password_and_saves_a_hash(): void
    {
        $user = User::factory()->create(['password' => 'CurrentPassword123!']);

        $this->actingAs($user)
            ->put(route('profile.password'), [
                'current_password' => 'CurrentPassword123!',
                'password' => 'NewPassword456!',
                'password_confirmation' => 'NewPassword456!',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Password changed.');

        $this->assertTrue(Hash::check('NewPassword456!', $user->fresh()->password));
    }

    public function test_password_change_rejects_an_incorrect_current_password(): void
    {
        $user = User::factory()->create(['password' => 'CurrentPassword123!']);

        $this->actingAs($user)
            ->put(route('profile.password'), [
                'current_password' => 'WrongPassword123!',
                'password' => 'NewPassword456!',
                'password_confirmation' => 'NewPassword456!',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('CurrentPassword123!', $user->fresh()->password));
    }

    public function test_replacing_a_profile_photo_removes_the_previous_file(): void
    {
        Storage::fake('public');
        $oldPhotoPath = 'profile-photos/old-photo.png';
        Storage::disk('public')->put($oldPhotoPath, 'old photo');
        $user = User::factory()->create(['profile_photo_path' => $oldPhotoPath]);

        $this->actingAs($user)
            ->patch(route('profile.update'), $this->profileData($user, [
                'profile_photo' => UploadedFile::fake()->image('new-photo.png'),
            ]))
            ->assertRedirect();

        $user->refresh();
        $this->assertNotSame($oldPhotoPath, $user->profile_photo_path);
        Storage::disk('public')->assertMissing($oldPhotoPath);
        Storage::disk('public')->assertExists($user->profile_photo_path);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function profileData(User $user, array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Ada',
            'middle_name' => '',
            'last_name' => 'Lovelace',
            'email' => $user->email,
        ], $overrides);
    }
}
