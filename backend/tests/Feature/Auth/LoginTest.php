<?php

namespace Tests\Feature\Auth;

use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use PHPOpenSourceSaver\JWTAuth\JWTAuth;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_can_register(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Hana Sato',
            'email' => 'hana@example.com',
            'password' => 'a-good-password',
        ], ['Accept-Language' => 'ja']);

        $response->assertCreated()
            ->assertJsonPath('data.user.name', 'Hana Sato')
            ->assertJsonPath('data.user.locale', 'ja')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.expires_in', 900)
            ->assertJsonMissingPath('data.user.password');

        $user = User::sole();
        $this->assertTrue(Hash::check('a-good-password', $user->password));
        $this->useToken($response)->getJson('/api/v1/me')->assertJsonPath('data.email', 'hana@example.com');
    }

    public function test_nobody_can_register_as_an_admin(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Hana Sato',
            'email' => 'hana@example.com',
            'password' => 'a-good-password',
            'is_admin' => true,
        ])->assertCreated()->assertJsonPath('data.user.is_admin', false);

        $this->assertFalse(User::sole()->is_admin);
    }

    public function test_registration_explains_what_is_wrong(): void
    {
        User::factory()->create(['email' => 'hana@example.com']);

        $this->postJson('/api/v1/auth/register', ['email' => 'HANA@example.com', 'password' => 'short'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name' => 'The name field is required.',
                'email' => 'The email has already been taken.',
                'password' => 'The password field must be at least 8 characters.',
            ]);

        $this->postJson('/api/v1/auth/register', ['email' => 'hana@example.com', 'password' => 'short'], ['Accept-Language' => 'ja'])
            ->assertJsonValidationErrors([
                'name' => 'お名前を入力してください。',
                'email' => 'このメールアドレスはすでに使われています。',
                'password' => 'パスワードは8文字以上で入力してください。',
            ]);
    }

    public function test_a_customer_can_log_in(): void
    {
        User::factory()->create(['email' => 'hana@example.com']);

        $response = $this->logIn('hana@example.com')->assertOk();

        $this->useToken($response)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.email', 'hana@example.com');
    }

    public function test_the_refresh_token_is_only_in_a_safe_cookie(): void
    {
        User::factory()->create(['email' => 'hana@example.com']);

        $response = $this->logIn('hana@example.com');
        $cookie = $response->getCookie('refresh_token', decrypt: false);

        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertTrue($cookie->isSecure());
        $this->assertSame('strict', $cookie->getSameSite());
        $this->assertSame('/api/v1/auth', $cookie->getPath());

        $token = (string) $cookie->getValue();
        $this->assertStringNotContainsString($token, (string) $response->getContent());
        $this->assertDatabaseMissing(RefreshToken::class, ['token_hash' => $token]);
        $this->assertDatabaseHas(RefreshToken::class, ['token_hash' => hash('sha256', $token)]);
    }

    public function test_a_wrong_password_and_an_unknown_email_look_the_same(): void
    {
        User::factory()->create(['email' => 'hana@example.com']);

        $wrongPassword = $this->logIn('hana@example.com', 'wrong')->assertUnprocessable();
        $unknownEmail = $this->logIn('nobody@example.com', 'wrong')->assertUnprocessable();

        $this->assertSame($wrongPassword->json(), $unknownEmail->json());
        $wrongPassword->assertCookieMissing('refresh_token');
    }

    public function test_guessing_a_password_is_slowed_down(): void
    {
        User::factory()->create(['email' => 'hana@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->logIn('hana@example.com', 'wrong')->assertUnprocessable();
        }

        $this->logIn('Hana@example.com')->assertTooManyRequests()->assertHeader('Retry-After');
    }

    public function test_a_list_instead_of_a_text_is_refused(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => ['a'], 'password' => ['b']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_the_account_needs_a_login(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized()->assertExactJson(['message' => 'Please log in.']);

        // A browser doesn't ask for JSON, but there is no page to send it to
        $this->get('/api/v1/me', ['Accept-Language' => 'ja'])
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'ログインしてください。']);
    }

    public function test_an_access_token_stops_working_after_15_minutes(): void
    {
        $token = $this->accessToken();
        $this->travel(14)->minutes();
        $this->withToken($token)->getJson('/api/v1/me')->assertOk();
        $this->forgetLogin();

        $this->travel(2)->minutes();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_a_changed_token_is_refused(): void
    {
        [$header, $payload, $signature] = explode('.', $this->accessToken());

        $claims = json_decode((string) base64_decode($payload), true);
        $claims['sub'] = (string) User::factory()->create()->id;
        $forged = rtrim(strtr(base64_encode((string) json_encode($claims)), '+/', '-_'), '=');

        $this->withToken("$header.$forged.$signature")->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_a_token_in_the_address_is_ignored(): void
    {
        $token = $this->accessToken();

        $this->getJson("/api/v1/me?token=$token")->assertUnauthorized();
    }

    /** @return TestResponse<Response> */
    private function logIn(string $email, string $password = 'password'): TestResponse
    {
        return $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => $password]);
    }

    private function accessToken(): string
    {
        $token = $this->app->make(JWTAuth::class)->fromUser(User::factory()->create());
        $this->forgetLogin();

        return $token;
    }
}
