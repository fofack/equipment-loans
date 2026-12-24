<?php

namespace Tests\Feature;

use App\Models\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateFirstManagerUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_verified_active_manager_only_once(): void
    {
        config([
            'app.manager_name' => 'Manager',
            'app.manager_email' => 'manager@example.com',
            'app.manager_password' => 'secret-password',
        ]);

        $this->artisan('app:create-manager')->assertSuccessful();
        $this->artisan('app:create-manager')->assertSuccessful();

        $manager = User::sole();
        $this->assertTrue($manager->isManager());
        $this->assertSame(UserStatus::ACTIVE, $manager->status);
        $this->assertNotNull($manager->email_verified_at);
        $this->assertTrue(Hash::check('secret-password', $manager->password));
    }

    public function test_it_fails_without_credentials(): void
    {
        config(['app.manager_email' => null, 'app.manager_password' => null]);

        $this->artisan('app:create-manager')->assertFailed();
        $this->assertDatabaseEmpty('users');
    }
}
