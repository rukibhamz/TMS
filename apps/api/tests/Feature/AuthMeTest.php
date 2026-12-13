<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class AuthMeTest extends TestCase
{
    use CreatesUsersWithRoles;
    use RefreshDatabase;

    public function test_unauthenticated_me_returns_401(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_authenticated_me_returns_user_with_roles(): void
    {
        $user = $this->createUserWithRole('staff');

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.roles.0', 'staff');
    }
}