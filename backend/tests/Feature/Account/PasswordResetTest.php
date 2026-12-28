<?php

namespace Tests\Feature\Account;

use App\Mail\AccountChanged;
use App\Mail\ResetPasswordLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->user = User::factory()->create(['email' => 'hana@example.com', 'locale' => 'ja']);
    }

    public function test_a_customer_chooses_a_new_password(): void
    {
        $this->user->refreshTokens()->create(['family' => 'a', 'token_hash' => 'a', 'expires_at' => now()->addDay()]);
        $token = $this->askForLink();

        $this->reset($token)->assertNoContent();

        $this->assertTrue(Hash::check('a-new-password', $this->user->refresh()->password));
        $this->assertSame(0, $this->user->refreshTokens()->count());
        Mail::assertQueued(AccountChanged::class, fn (AccountChanged $mail): bool => $mail->hasTo('hana@example.com') && $mail->locale === 'ja');

        // The link works only once
        $this->reset($token, 'another-password')->assertJsonValidationErrors(['token']);
    }

    public function test_a_stranger_can_not_find_out_who_has_an_account(): void
    {
        $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'hana@example.com']);
        $unknown = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nobody@example.com']);

        $this->assertSame([204, ''], [$known->status(), $known->getContent()]);
        $this->assertSame([204, ''], [$unknown->status(), $unknown->getContent()]);
        Mail::assertQueuedCount(1);

        $wrongToken = $this->reset('wrong')->json();
        $this->assertSame($wrongToken, $this->reset('wrong', email: 'nobody@example.com')->json());
    }

    public function test_the_link_ends_after_an_hour(): void
    {
        $token = $this->askForLink();
        $this->travel(61)->minutes();

        $this->reset($token)->assertJsonValidationErrors(['token' => 'This link is too old or was used already. Please ask for a new one.']);
        $this->assertTrue(Hash::check('password', $this->user->refresh()->password));
    }

    public function test_a_link_belongs_to_one_account(): void
    {
        $other = User::factory()->create();

        $this->reset($this->askForLink(), email: $other->email)->assertJsonValidationErrors(['token']);
        $this->assertTrue(Hash::check('password', $other->refresh()->password));
    }

    public function test_one_email_a_minute_and_five_tries(): void
    {
        foreach (range(1, 5) as $ignored) {
            $this->postJson('/api/v1/auth/forgot-password', ['email' => 'hana@example.com'])->assertNoContent();
        }

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'hana@example.com'])->assertTooManyRequests();
        Mail::assertQueuedCount(1);

        // The login has its own limit
        $this->postJson('/api/v1/auth/login', ['email' => 'hana@example.com', 'password' => 'password'])->assertOk();
    }

    public function test_the_token_is_not_readable_in_the_queue(): void
    {
        // The real mailer again, instead of the one from setUp
        $this->app->forgetInstance('mail.manager');
        Mail::clearResolvedInstances();
        config(['queue.default' => 'database']);

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'hana@example.com'])->assertNoContent();

        $payload = DB::table('jobs')->sole()->payload;
        $this->assertStringNotContainsString('hana@example.com', $payload);
        $this->assertStringNotContainsString('token', $payload);
    }

    public function test_the_email(): void
    {
        (new ResetPasswordLink('hana+shop@example.com', 'abc'))->locale('ja')
            ->assertHasSubject('パスワードの再設定')
            ->assertSeeInHtml(config('app.url').'/reset-password#token=abc&email=hana%2Bshop%40example.com')
            ->assertSeeInText('60分間');
        (new AccountChanged('email'))->locale('en')->assertHasSubject('Your email address was changed');
    }

    private function askForLink(): string
    {
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'hana@example.com'])->assertNoContent();

        $mail = Mail::queued(ResetPasswordLink::class)->sole();
        $this->assertTrue($mail->hasTo('hana@example.com'));
        $this->assertSame('ja', $mail->locale);
        preg_match('/#token=(\w+)/', $mail->render(), $matches);

        return $matches[1] ?? '';
    }

    /** @return TestResponse<Response> */
    private function reset(string $token, string $password = 'a-new-password', string $email = 'hana@example.com'): TestResponse
    {
        return $this->postJson('/api/v1/auth/reset-password', compact('email', 'token', 'password'));
    }
}
