<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\UserProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MicrosoftAuthProvisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_provision_creates_user_on_first_login(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $provisioner = app(UserProvisioner::class);
        $oid = '11111111-1111-1111-1111-111111111111';

        $user = $provisioner->fromEntra($oid, 'Ada Lovelace', 'ada@example.com', 'Analyst');

        $this->assertDatabaseCount('users', 1);
        $this->assertSame($oid, $user->entra_oid);
        $this->assertTrue($user->hasRole('staff'));
    }

    public function test_second_login_updates_without_duplicate(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $provisioner = app(UserProvisioner::class);
        $oid = '22222222-2222-2222-2222-222222222222';

        $first = $provisioner->fromEntra($oid, 'Old Name', 'old@example.com', 'Old Title');
        $second = $provisioner->fromEntra($oid, 'New Name', 'new@example.com', 'New Title');

        $this->assertDatabaseCount('users', 1);
        $this->assertSame($first->id, $second->id);
        $this->assertSame('New Name', $second->fresh()->name);
        $this->assertSame('new@example.com', $second->fresh()->email);
        $this->assertSame('New Title', $second->fresh()->job_title);

        $this->assertSame(1, User::query()->where('entra_oid', $oid)->count());
    }
}