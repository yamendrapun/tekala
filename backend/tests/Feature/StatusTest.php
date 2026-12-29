<?php

namespace Tests\Feature;

use Illuminate\Testing\Fluent\AssertableJson;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StatusTest extends TestCase
{
    public function test_the_api_works(): void
    {
        $this->getJson('/api/v1/status')
            ->assertOk()
            ->assertExactJson(['data' => ['name' => 'Tekala', 'status' => 'ok', 'locale' => 'en', 'is_demo' => false]]);
    }

    #[DataProvider('languages')]
    public function test_the_language_comes_from_the_request(string $asked, string $answered): void
    {
        $this->getJson('/api/v1/status', ['Accept-Language' => $asked])
            ->assertJsonPath('data.locale', $answered)
            ->assertHeader('Content-Language', $answered);
    }

    /** @return array<string, array{string, string}> */
    public static function languages(): array
    {
        return [
            'Japanese' => ['ja', 'ja'],
            'Japanese in Japan, as browsers send it' => ['ja-JP,ja;q=0.9,en;q=0.8', 'ja'],
            'English in Great Britain' => ['en-GB', 'en'],
            'a language we do not have' => ['fr', 'en'],
        ];
    }

    public function test_an_unknown_address_gives_a_json_error(): void
    {
        // Without getJson(), because a visitor's browser asks for HTML
        $this->get('/api/v1/nothing-here')
            ->assertNotFound()
            ->assertJson(fn (AssertableJson $json) => $json->whereType('message', 'string')->etc());
    }

    public function test_too_many_requests_are_refused(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/v1/status')->assertOk();
        }

        $this->getJson('/api/v1/status')->assertTooManyRequests();
    }
}
