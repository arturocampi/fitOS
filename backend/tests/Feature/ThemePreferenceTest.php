<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemePreferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_theme_defaults_to_dark_and_partial_updates_preserve_other_preferences(): void
    {
        $user = User::factory()->create();
        $user->profile()->create(['height_cm' => 180, 'unit_system' => 'imperial']);
        $this->actingAs($user)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.profile.theme', 'dark');
        $this->patchJson('/api/v1/me/profile', ['theme' => 'light'])
            ->assertOk()->assertJsonPath('data.profile.theme', 'light')
            ->assertJsonPath('data.profile.height_cm', 180)->assertJsonPath('data.profile.unit_system', 'imperial');
        $this->patchJson('/api/v1/me/profile', ['date_format' => 'MM/DD/YYYY'])
            ->assertOk()->assertJsonPath('data.profile.theme', 'light');
        $this->getJson('/api/v1/me')->assertJsonPath('data.profile.theme', 'light');
        $this->assertDatabaseHas('user_profiles', ['user_id' => $user->id, 'theme' => 'light']);
        foreach (['graphite', '', null, ['light']] as $invalid) {
            $this->patchJson('/api/v1/me/profile', ['theme' => $invalid])
                ->assertUnprocessable()->assertJsonValidationErrors('theme');
        }
        $this->assertDatabaseHas('user_profiles', ['user_id' => $user->id, 'theme' => 'light']);
        $this->patchJson('/api/v1/me/profile', ['theme' => 'dark'])->assertOk()->assertJsonPath('data.profile.theme', 'dark');
    }

    public function test_the_theme_requires_authentication_and_is_private_to_each_account(): void
    {
        $this->patchJson('/api/v1/me/profile', ['theme' => 'light'])->assertUnauthorized();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $owner->profile()->create([]);
        $other->profile()->create([]);
        $this->actingAs($owner)->patchJson('/api/v1/me/profile', ['theme' => 'light'])->assertOk();
        $this->actingAs($other)->getJson('/api/v1/me')->assertJsonPath('data.profile.theme', 'dark');
        $this->actingAs($owner)->getJson('/api/v1/me')->assertJsonPath('data.profile.theme', 'light');
    }
}
