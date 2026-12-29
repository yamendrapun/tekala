<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WebsiteTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        parent::setUp();

        // Another file, so that a website that was really built stays as it is
        $this->file = (string) tempnam(sys_get_temp_dir(), 'website');
        file_put_contents($this->file, '<div id="root"></div>');
        config(['shop.website' => $this->file]);
    }

    protected function tearDown(): void
    {
        @unlink($this->file);

        parent::tearDown();
    }

    #[DataProvider('pages')]
    public function test_every_page_of_the_website_gets_the_same_file(string $address): void
    {
        $response = $this->get($address)->assertOk()->assertSee('<div id="root"></div>', false);

        $this->assertStringContainsString('text/html', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('no-cache', (string) $response->headers->get('Cache-Control'));
    }

    /** @return array<string, array{string}> */
    public static function pages(): array
    {
        return ['home' => ['/'], 'a craft' => ['/products/tea-bowl'], 'admin' => ['/admin/orders?page=2'], 'like the API' => ['/apis']];
    }

    #[DataProvider('otherAddresses')]
    public function test_a_missing_file_or_api_address_is_not_a_page(string $address): void
    {
        $this->get($address)->assertNotFound()->assertHeader('Content-Type', 'application/json');
    }

    /** @return array<string, array{string}> */
    public static function otherAddresses(): array
    {
        return [
            'API' => ['/api/v1/nothing'],
            'start of the API' => ['/api'],
            'picture' => ['/storage/products/nothing.webp'],
            'old script' => ['/assets/index-old.js'],
            'icon' => ['/apple-touch-icon.png'],
        ];
    }

    public function test_without_a_built_website_there_is_no_page(): void
    {
        unlink($this->file);

        $this->get('/')->assertNotFound();
    }
}
