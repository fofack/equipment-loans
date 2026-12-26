<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Enums\UserStatus;
use App\Models\Loan;
use App\Models\User;
use App\Notifications\MemberInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class MembershipTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->manager = User::factory()->manager()->create();
        Sanctum::actingAs($this->manager);
    }

    private function inviteAwa(): User
    {
        $this->postJson('/api/members', ['name' => 'Awa', 'email' => 'Awa@example.com'])->assertCreated();

        return User::where('email', 'awa@example.com')->sole();
    }

    /** Jeton du dernier lien envoyé au membre. */
    private function sentToken(User $member): string
    {
        $invitation = Notification::sent($member, MemberInvitation::class)->last();

        return Str::after($invitation->activationUrl(), '#token=');
    }

    private function activate(string $token, string $password = 'motdepasse1'): TestResponse
    {
        return $this->postJson('/api/auth/activate', [
            'token' => $token,
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }

    private function createLoan(User $member, bool $returned): Loan
    {
        $category = Category::create(['name_fr' => 'Informatique', 'name_en' => 'IT']);

        return $member->loans()->create([
            'equipment_id' => $category->equipments()->create(['name' => 'Portable'])->id,
            'borrowed_at' => now()->subWeek(),
            'due_at' => now(),
            'returned_at' => $returned ? now() : null,
        ]);
    }

    public function test_manager_invites_a_member_who_activates_the_account(): void
    {
        $this->freezeSecond();
        $awa = $this->inviteAwa();

        $this->assertSame(UserStatus::INVITED, $awa->status);
        $this->assertFalse($awa->isManager());
        $this->assertNull($awa->password);
        $this->assertTrue($awa->userActivation->activation_token_expires_at->equalTo(now()->addDays(7)));
        Notification::assertSentToTimes($awa, MemberInvitation::class, 1);

        $this->activate($this->sentToken($awa))->assertNoContent();

        $awa->refresh();
        $this->assertTrue($awa->isActive());
        $this->assertNotNull($awa->email_verified_at);
        $this->postJson('/api/auth/login', ['email' => 'awa@example.com', 'password' => 'motdepasse1'])->assertOk();
    }

    public function test_activation_link_works_only_once(): void
    {
        $token = $this->sentToken($this->inviteAwa());
        $this->activate($token)->assertNoContent();

        $this->activate($token, 'autremotdepasse2')->assertGone();

        $this->postJson('/api/auth/login', ['email' => 'awa@example.com', 'password' => 'motdepasse1'])->assertOk();
    }

    public function test_activation_link_expires_after_seven_days(): void
    {
        $awa = $this->inviteAwa();

        $this->travel(7)->days();
        $this->travel(1)->minutes();

        $this->activate($this->sentToken($awa))
            ->assertGone();
        $this->assertSame(UserStatus::INVITED, $awa->fresh()->status);
    }

    public function test_a_rejected_password_does_not_consume_the_link(): void
    {
        $token = $this->sentToken($this->inviteAwa());

        $this->activate($token, 'court')->assertJsonValidationErrors(['password']);

        $this->activate($token)->assertNoContent();
    }

    public function test_resending_an_invitation_replaces_the_link(): void
    {
        $awa = $this->inviteAwa();
        $oldToken = $this->sentToken($awa);
        $this->travel(8)->days();

        $this->postJson("/api/members/{$awa->id}/invitation")->assertNoContent();

        $this->activate($oldToken)->assertGone();
        $this->activate($this->sentToken($awa))->assertNoContent();
        $this->postJson("/api/members/{$awa->id}/invitation")->assertConflict();
    }

    public function test_an_email_can_only_be_invited_once(): void
    {
        $this->inviteAwa();

        $this->postJson('/api/members', ['name' => 'Awa', 'email' => 'AWA@example.com'])
            ->assertJsonValidationErrors(['email' => 'validation.unique']);
    }

    public function test_nothing_is_saved_when_the_email_cannot_be_sent(): void
    {
        Notification::shouldReceive('send')->andThrow(new RuntimeException('SMTP indisponible'));

        $this->postJson('/api/members', ['name' => 'Awa', 'email' => 'awa@example.com'])->assertServerError();

        $this->assertDatabaseMissing('users', ['email' => 'awa@example.com']);
        $this->assertDatabaseEmpty('user_activations');
    }

    public function test_a_member_who_returned_everything_can_be_deactivated(): void
    {
        $member = User::factory()->create();
        $loan = $this->createLoan($member, returned: true);
        $member->createToken('test');

        $this->postJson("/api/members/{$member->id}/deactivate")
            ->assertOk()
            ->assertJsonPath('data.status', 'disabled');

        $this->assertModelExists($loan);
        $this->assertSame(0, $member->tokens()->count());
        $this->postJson('/api/auth/login', ['email' => $member->email, 'password' => 'password'])->assertForbidden();
    }

    public function test_a_member_with_unreturned_equipment_cannot_be_deactivated(): void
    {
        $member = User::factory()->create();
        $this->createLoan($member, returned: false);

        $this->postJson("/api/members/{$member->id}/deactivate")
            ->assertConflict();

        $this->assertTrue($member->fresh()->isActive());
    }

    public function test_deactivating_an_invited_member_cancels_the_link(): void
    {
        $awa = $this->inviteAwa();

        $this->postJson("/api/members/{$awa->id}/deactivate")->assertOk();

        $this->activate($this->sentToken($awa))->assertGone();
        $this->assertDatabaseEmpty('user_activations');
    }

    public function test_a_manager_cannot_be_deactivated(): void
    {
        $this->postJson("/api/members/{$this->manager->id}/deactivate")->assertConflict();

        $this->assertTrue($this->manager->fresh()->isActive());
    }

    public function test_list_contains_only_members(): void
    {
        User::factory()->create(['name' => 'Zoé']);
        User::factory()->invited()->create(['name' => 'Awa']);

        $this->getJson('/api/members')
            ->assertOk()
            ->assertJsonPath('data.*.name', ['Awa', 'Zoé'])
            ->assertJsonPath('meta.total', 2);
    }

    public function test_only_a_manager_can_manage_members(): void
    {
        $member = User::factory()->create();
        $routes = [['GET', ''], ['POST', ''], ['POST', "/{$member->id}/invitation"], ['POST', "/{$member->id}/deactivate"]];

        Sanctum::actingAs($member);
        foreach ($routes as [$method, $path]) {
            $this->json($method, "/api/members$path")->assertForbidden();
        }

        $this->app['auth']->forgetGuards();
        foreach ($routes as [$method, $path]) {
            $this->json($method, "/api/members$path")->assertUnauthorized();
        }
    }

    public function test_invitation_email_is_in_french(): void
    {
        $html = (string) (new MemberInvitation('abc'))->toMail(User::factory()->make(['name' => 'Awa']))->render();

        foreach (['Bonjour Awa,', 'valable 7 jours', 'Choisir mon mot de passe', 'Cordialement,', 'Tous droits réservés.', 'copiez cette adresse'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('Regards', $html);
    }
}
