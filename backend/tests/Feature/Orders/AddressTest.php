<?php

namespace Tests\Feature\Orders;

use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressTest extends TestCase
{
    use RefreshDatabase;

    private const array ADDRESS = [
        'name' => '佐藤 花',
        'phone' => '09012345678',
        'postal_code' => '100-0001',
        'prefecture' => '東京都',
        'city' => '千代田区',
        'line1' => '千代田1-1',
        'line2' => null,
    ];

    public function test_a_customer_saves_changes_and_deletes_an_address(): void
    {
        $this->actingAs(User::factory()->create());

        $id = $this->postJson('/api/v1/addresses', self::ADDRESS)->assertCreated()->json('data.id');
        $this->getJson('/api/v1/addresses')->assertExactJson(['data' => [['id' => $id, ...self::ADDRESS]]]);

        $this->patchJson("/api/v1/addresses/$id", ['line2' => '101'])->assertOk()
            ->assertExactJson(['data' => ['id' => $id, ...self::ADDRESS, 'line2' => '101']]);

        $this->deleteJson("/api/v1/addresses/$id")->assertNoContent();
        $this->assertDatabaseEmpty(Address::class);
    }

    public function test_numbers_are_accepted_as_people_write_them(): void
    {
        $this->actingAs(User::factory()->create());

        foreach ([['090-1234-5678', '1000001'], ['０９０１２３４５６７８', '１００－０００１'], ['090 1234 5678', '100ー0001']] as [$phone, $postalCode]) {
            $this->postJson('/api/v1/addresses', [...self::ADDRESS, 'phone' => $phone, 'postal_code' => $postalCode])
                ->assertCreated()
                ->assertJsonPath('data.phone', '09012345678')
                ->assertJsonPath('data.postal_code', '100-0001');
        }
    }

    public function test_a_wrong_address_is_explained(): void
    {
        $this->actingAs(User::factory()->create());

        $this->postJson('/api/v1/addresses')->assertJsonValidationErrors(['name', 'phone', 'postal_code', 'prefecture', 'city', 'line1']);

        $wrong = ['phone' => '12345', 'postal_code' => '12', 'prefecture' => 'Tokyo', 'city' => ['a']];
        $this->postJson('/api/v1/addresses', [...self::ADDRESS, ...$wrong], ['Accept-Language' => 'ja'])
            ->assertOnlyJsonValidationErrors([
                'phone' => '正しい電話番号を入力してください。',
                'postal_code' => '正しい郵便番号を入力してください。',
                'prefecture' => '選択した都道府県は正しくありません。',
                'city' => '市区町村は文字で入力してください。',
            ]);
    }

    public function test_another_customers_address_does_not_exist(): void
    {
        $address = Address::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->getJson('/api/v1/addresses')->assertJsonCount(0, 'data');
        $this->patchJson("/api/v1/addresses/$address->id", ['name' => 'Me'])->assertNotFound();
        $this->deleteJson("/api/v1/addresses/$address->id")->assertNotFound();
        $this->assertModelExists($address);
    }

    public function test_there_is_a_limit(): void
    {
        $user = User::factory()->has(Address::factory()->count(10))->create();

        $this->actingAs($user)->postJson('/api/v1/addresses', self::ADDRESS)->assertConflict()
            ->assertJsonPath('message', 'You have saved too many addresses. Please delete one first.');
    }

    public function test_a_visitor_has_no_addresses(): void
    {
        $this->getJson('/api/v1/addresses')->assertUnauthorized();
        $this->postJson('/api/v1/addresses', self::ADDRESS)->assertUnauthorized();
    }
}
