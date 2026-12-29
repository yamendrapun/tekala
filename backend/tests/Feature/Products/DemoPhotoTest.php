<?php

namespace Tests\Feature\Products;

use App\Models\ProductIdea;
use App\Models\ProductImage;
use App\Models\User;
use Database\Seeders\PhotoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_demo_photos_can_be_added_twice(): void
    {
        Storage::fake('public');
        $this->seed();
        // The demo accounts can't add an address in the live demo
        $this->assertSame(2, User::whereIn('email', config()->array('shop.demo_accounts'))->has('addresses', '=', 1)->count());
        $this->seed(PhotoSeeder::class);

        // All 24 crafts and 6 ideas, each in two sizes
        $this->assertSame(24, ProductImage::count());
        $this->assertSame(0, ProductIdea::whereNull('image_path')->count());
        $this->assertCount(60, Storage::disk('public')->allFiles());

        $this->getJson('/api/v1/products/tea-bowl', ['Accept-Language' => 'ja'])
            ->assertJsonPath('data.images.0.alt', '花模様が描かれた灰色の茶碗');
    }

    public function test_every_photo_has_a_credit(): void
    {
        $credits = $this->getJson('/api/v1/photo-credits')->assertOk()->json('data');

        $this->assertCount(count((array) glob(database_path('photos/*.webp'))), $credits);

        foreach ($credits as $credit) {
            $this->assertNotContains('', $credit);
            $this->assertStringStartsWith('https://', $credit['license_url']);
            $this->assertStringStartsWith('https://', $credit['source_url']);
        }

        $urls = array_column($credits, 'license_url', 'license');
        $this->assertSame('https://creativecommons.org/licenses/by-sa/4.0/', $urls['CC BY-SA 4.0']);
        $this->assertSame('https://unsplash.com/license', $urls['Unsplash License']);
    }

    public function test_the_credits_are_in_the_language_of_the_visitor(): void
    {
        $this->getJson('/api/v1/photo-credits', ['Accept-Language' => 'ja'])->assertJsonPath('data.0', [
            'description' => '花模様が描かれた灰色の茶碗',
            'title' => 'Aichi Prefectural Ceramic Museum 2018 (011)',
            'author' => 'Gryffindor',
            'license' => 'CC0',
            'license_url' => 'https://creativecommons.org/publicdomain/zero/1.0/',
            'source_url' => 'https://commons.wikimedia.org/wiki/File:Aichi_Prefectural_Ceramic_Museum_2018_(011).jpg',
        ]);
    }
}
