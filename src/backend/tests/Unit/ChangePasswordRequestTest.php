<?php

namespace Tests\Unit;

use App\Http\Requests\Auth\ChangePasswordRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ChangePasswordRequestTest extends TestCase
{
    /** @return array<string, array{string, string, bool}> */
    public static function passwords(): array
    {
        return [
            'valid' => ['nouveau123', 'nouveau123', true],
            'too short' => ['abc123', 'abc123', false],
            'too long' => [str_repeat('a1', 37), str_repeat('a1', 37), false],
            'without numbers' => ['motdepasse', 'motdepasse', false],
            'without letters' => ['1234567890', '1234567890', false],
            'not confirmed' => ['nouveau123', 'different123', false],
            'same as current' => ['ancien123', 'ancien123', false],
        ];
    }

    #[DataProvider('passwords')]
    public function test_new_password_rules(string $password, string $confirmation, bool $valid): void
    {
        $validator = Validator::make([
            'current_password' => 'ancien123',
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], ['password' => (new ChangePasswordRequest)->rules()['password']]);

        $this->assertSame($valid, $validator->passes());
    }
}
