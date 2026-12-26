<?php

namespace Tests\Unit;

use App\Models\UserActivation;
use App\Notifications\MemberInvitation;
use Tests\TestCase;

class UserActivationTest extends TestCase
{
    public function test_link_expires_after_its_expiration_date(): void
    {
        $this->freezeSecond();
        $activation = new UserActivation(['activation_token_expires_at' => now()->addDays(7)]);

        $this->travel(7 * 24 * 60 - 1)->minutes();
        $this->assertFalse($activation->isExpired());

        $this->travel(2)->minutes();
        $this->assertTrue($activation->isExpired());
    }

    public function test_token_is_never_stored_in_clear(): void
    {
        $hash = UserActivation::hashToken('secret');

        $this->assertNotSame('secret', $hash);
        $this->assertSame($hash, UserActivation::hashToken('secret'));
        $this->assertArrayNotHasKey('activation_token_hash', (new UserActivation(['activation_token_hash' => $hash]))->toArray());
    }

    public function test_invitation_links_to_the_frontend(): void
    {
        config(['app.frontend_url' => 'https://exemple.com/']);

        $this->assertSame('https://exemple.com/activation#token=abc', (new MemberInvitation('abc'))->activationUrl());
    }
}
