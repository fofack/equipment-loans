<?php

namespace Tests\Unit;

use App\Http\Resources\UserResource;
use App\Models\Enums\UserRole;
use App\Models\Enums\UserStatus;
use App\Models\User;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserTest extends TestCase
{
    /** @return array<string, array{UserStatus, bool}> */
    public static function statuses(): array
    {
        return [
            'active' => [UserStatus::ACTIVE, true],
            'invited' => [UserStatus::INVITED, false],
            'disabled' => [UserStatus::DISABLED, false],
        ];
    }

    #[DataProvider('statuses')]
    public function test_only_active_status_is_active(UserStatus $status, bool $expected): void
    {
        $this->assertSame($expected, (new User(['status' => $status]))->isActive());
    }

    public function test_only_manager_role_is_manager(): void
    {
        $this->assertTrue((new User(['role' => UserRole::MANAGER]))->isManager());
        $this->assertFalse((new User(['role' => UserRole::MEMBER]))->isManager());
    }

    public function test_resource_exposes_only_public_fields(): void
    {
        $user = User::factory()->make();

        $data = (new UserResource($user))->toArray(new Request);

        $this->assertSame(['id', 'name', 'email', 'role', 'status'], array_keys($data));
    }
}
