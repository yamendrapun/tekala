<?php

namespace Tests\Feature\Auth;

use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class RefreshTokenTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    public function test_a_refresh_token_gives_a_new_login(): void
    {
        $first = $this->logIn();
        $this->travel(1)->hours();

        $response = $this->refresh($first)->assertOk()->assertJsonPath('data.user.id', $this->user->id);

        $this->assertNotSame($first, $this->refreshTokenFrom($response));
        $this->useToken($response)->getJson('/api/v1/me')->assertOk();
    }

    public function test_each_visit_keeps_the_customer_logged_in_for_14_more_days(): void
    {
        $token = $this->logIn();

        $this->travel(13)->days();
        $token = $this->refreshTokenFrom($this->refresh($token)->assertOk());

        $this->travel(13)->days();
        $token = $this->refreshTokenFrom($this->refresh($token)->assertOk());

        $this->travel(15)->days();
        $this->refresh($token)->assertUnauthorized();
    }

    public function test_an_old_refresh_token_ends_the_whole_login(): void
    {
        $stolen = $this->logIn();
        $otherDevice = $this->logIn();
        $current = $this->refreshTokenFrom($this->refresh($stolen));
        $this->travel(31)->seconds();

        $this->refresh($stolen)->assertUnauthorized();

        $this->refresh($current)->assertUnauthorized();
        $this->refresh($otherDevice)->assertOk();
    }

    public function test_two_tabs_can_refresh_at_the_same_moment(): void
    {
        $token = $this->logIn();

        $firstTab = $this->refreshTokenFrom($this->refresh($token)->assertOk());
        $secondTab = $this->refreshTokenFrom($this->refresh($token)->assertOk());

        $this->travel(1)->minutes();
        $this->refresh($firstTab)->assertOk();
        $this->refresh($secondTab)->assertOk();
    }

    public function test_a_missing_or_unknown_refresh_token_is_refused(): void
    {
        $this->postJson('/api/v1/auth/refresh')->assertUnauthorized();
        $this->refresh('made-up')->assertUnauthorized();
        $this->call('POST', '/api/v1/auth/refresh', cookies: ['refresh_token' => ['a list']])->assertUnauthorized();
        $this->call('POST', '/api/v1/auth/logout', cookies: ['refresh_token' => ['a list']])->assertNoContent();
    }

    public function test_logout_ends_both_tokens(): void
    {
        $response = $this->postJson('/api/v1/auth/login', ['email' => $this->user->email, 'password' => 'password']);
        $refreshToken = $this->refreshTokenFrom($response);
        $otherDevice = $this->logIn();

        $this->useToken($response)
            ->withUnencryptedCookie('refresh_token', $refreshToken)
            ->withCredentials()
            ->postJson('/api/v1/auth/logout')
            ->assertNoContent()
            ->assertCookieExpired('refresh_token');

        $this->useToken($response)->getJson('/api/v1/me')->assertUnauthorized();
        $this->refresh($refreshToken)->assertUnauthorized();
        $this->refresh($otherDevice)->assertOk();
    }

    public function test_logout_works_after_the_access_token_expired(): void
    {
        $token = $this->logIn();
        $this->travel(1)->hours();

        $this->withUnencryptedCookie('refresh_token', $token)->withCredentials()
            ->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->refresh($token)->assertUnauthorized();
    }

    public function test_expired_refresh_tokens_are_deleted(): void
    {
        $this->logIn();
        $this->travel(10)->days();
        $this->logIn();
        $this->travel(5)->days();

        $this->artisan('model:prune', ['--model' => [RefreshToken::class]]);

        $this->assertDatabaseCount(RefreshToken::class, 1);
    }

    private function logIn(): string
    {
        return $this->refreshTokenFrom(
            $this->postJson('/api/v1/auth/login', ['email' => $this->user->email, 'password' => 'password'])->assertOk(),
        );
    }

    /** @return TestResponse<Response> */
    private function refresh(string $token): TestResponse
    {
        $this->forgetLogin();

        return $this->withUnencryptedCookie('refresh_token', $token)
            ->withCredentials()
            ->postJson('/api/v1/auth/refresh');
    }

    /** @param  TestResponse<Response>  $response */
    private function refreshTokenFrom(TestResponse $response): string
    {
        return (string) $response->getCookie('refresh_token', decrypt: false)?->getValue();
    }
}
