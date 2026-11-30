<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_preferences_are_per_account_and_invalid_updates_do_not_change_saved_values(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user)->getJson('/api/auth/account/preferences')->assertOk()->assertJsonPath('theme', 'auto')->assertJsonPath('language_code', 'id');
        $this->patchJson('/api/auth/account/preferences', ['theme' => 'dark'])->assertOk()->assertJsonPath('theme', 'dark');
        $this->patchJson('/api/auth/account/preferences', ['theme' => 'unknown'])->assertUnprocessable();
        $this->actingAs($other)->getJson('/api/auth/account/preferences')->assertJsonPath('theme', 'auto');
        $this->actingAs($user)->getJson('/api/auth/account/preferences')->assertJsonPath('theme', 'dark');
    }

    public function test_local_password_change_checks_old_password_and_revokes_previous_sessions(): void
    {
        $user = User::factory()->create();
        DB::table('auth_identities')->insert(['user_id' => $user->id, 'provider' => 'local', 'provider_subject' => 'p', 'username' => 'p', 'password_hash' => Hash::make('oldpwd')]);
        $this->actingAs($user)->withSession(['auth_provider' => 'local', 'account_session_version' => 0]);
        $this->postJson('/api/auth/account/password', ['current_password' => 'bad', 'password' => 'newpwd', 'password_confirmation' => 'newpwd'])->assertUnprocessable();
        $this->postJson('/api/auth/account/password', ['current_password' => 'oldpwd', 'password' => 'newpwd', 'password_confirmation' => 'newpwd'])->assertNoContent();
        $this->assertTrue(Hash::check('newpwd', DB::table('auth_identities')->where('user_id', $user->id)->value('password_hash')));
        $this->getJson('/api/auth/account/preferences')->assertOk();
        $this->actingAs($user->fresh())->withSession(['account_session_version' => 0])->getJson('/api/auth/account/preferences')->assertUnauthorized();
    }

    public function test_doran_identity_cannot_change_local_password_even_if_both_identities_exist(): void
    {
        $user = User::factory()->create();
        DB::table('auth_identities')->insert([
            ['user_id' => $user->id, 'provider' => 'local', 'provider_subject' => 'local', 'username' => 'local', 'password_hash' => Hash::make('oldpwd')],
            ['user_id' => $user->id, 'provider' => 'doran', 'provider_subject' => 'doran', 'username' => 'doran', 'password_hash' => null],
        ]);
        $this->actingAs($user)->withSession(['auth_provider' => 'local'])
            ->postJson('/api/auth/account/password', ['current_password' => 'oldpwd', 'password' => 'newpwd', 'password_confirmation' => 'newpwd'])->assertForbidden();
    }

    public function test_photo_replacement_and_removal_are_private_to_account(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user)->postJson('/api/auth/account/photo', ['photo' => UploadedFile::fake()->image('one.jpg')])->assertOk();
        $first = DB::table('users')->where('id', $user->id)->value('profile_picture_key');
        Storage::disk('local')->assertExists($first);
        $this->postJson('/api/auth/account/photo', ['photo' => UploadedFile::fake()->create('bad.txt', 1, 'text/plain')])->assertUnprocessable();
        Storage::disk('local')->assertExists($first);
        $this->postJson('/api/auth/account/photo', ['photo' => UploadedFile::fake()->image('two.png')])->assertOk();
        Storage::disk('local')->assertMissing($first);
        $this->actingAs($other)->get('/api/auth/account/photo')->assertNotFound();
        $this->actingAs($user)->deleteJson('/api/auth/account/photo')->assertNoContent();
        $this->assertNull(DB::table('users')->where('id', $user->id)->value('profile_picture_key'));
    }
}
