<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\ProductIdea;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class PictureTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->product = Product::factory()->create(['slug' => 'scarf']);
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_a_picture_is_saved_in_two_sizes(): void
    {
        $this->upload(UploadedFile::fake()->image('../../shell.php.jpg', 3200, 2400))->assertCreated()
            ->assertJson(['data' => ['alt_en' => 'A scarf', 'alt_ja' => 'スカーフ', 'position' => 1]]);

        $path = ProductImage::sole()->path;
        // The name of the uploaded file is not used
        $this->assertMatchesRegularExpression('~^products/[0-9a-z]{26}\.webp$~', $path);
        $this->assertSame([1600, 1200, 'image/webp'], $this->sizeOf($path));
        $this->assertSame([600, 450, 'image/webp'], $this->sizeOf(str_replace('.webp', '-small.webp', $path)));

        $this->getJson('/api/v1/products/scarf')
            ->assertJsonPath('data.image.alt', 'A scarf')
            ->assertJsonPath('data.images.0.url', Storage::disk('public')->url($path));
    }

    public function test_a_small_picture_is_not_made_larger(): void
    {
        $this->upload(UploadedFile::fake()->image('a.png', 500, 400))->assertCreated();

        $this->assertSame([500, 400, 'image/webp'], $this->sizeOf(ProductImage::sole()->path));
    }

    public function test_a_phone_photo_stands_upright_and_loses_its_notes(): void
    {
        $photo = (string) UploadedFile::fake()->image('a.jpg', 800, 600)->get();
        // Says that the phone was turned to the right
        $notes = "Exif\0\0II*\0".pack('VvvvVvvV', 8, 1, 0x0112, 3, 1, 6, 0, 0);
        $photo = substr($photo, 0, 2)."\xFF\xE1".pack('n', strlen($notes) + 2).$notes.substr($photo, 2);

        $this->upload(UploadedFile::fake()->createWithContent('a.jpg', $photo))->assertCreated();

        $path = ProductImage::sole()->path;
        $this->assertSame([600, 800, 'image/webp'], $this->sizeOf($path));
        $this->assertStringNotContainsStringIgnoringCase('exif', (string) Storage::disk('public')->get($path));
    }

    public function test_other_files_are_refused(): void
    {
        $files = [
            UploadedFile::fake()->createWithContent('a.jpg', '<?php echo 1;'),
            UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="500" height="500"/>'),
            UploadedFile::fake()->image('a.gif', 500, 500),
            UploadedFile::fake()->image('small.jpg', 399, 500),
            UploadedFile::fake()->image('large.jpg', 500, 6001),
            UploadedFile::fake()->image('heavy.jpg', 500, 500)->size(10241),
            // The start of a real picture
            UploadedFile::fake()->createWithContent('a.png', substr((string) UploadedFile::fake()->image('a.png', 500, 500)->get(), 0, 60)),
        ];

        foreach ($files as $file) {
            $this->upload($file)->assertJsonValidationErrors(['image']);
        }

        $this->postJson("/api/v1/admin/products/{$this->product->id}/images")->assertJsonValidationErrors(['image', 'alt_en', 'alt_ja']);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_the_admin_chooses_the_main_picture(): void
    {
        [$a, $b, $c] = array_map(fn (): int => $this->upload()->json('data.id'), range(1, 3));

        $this->patchJson("/api/v1/admin/images/$c", ['position' => 1, 'alt_en' => 'The back'])->assertOk()
            ->assertJson(['data' => ['position' => 1, 'alt_en' => 'The back', 'alt_ja' => 'スカーフ']]);
        $this->assertSame([$c, $a, $b], $this->product->images()->pluck('id')->all());

        // Further than the end is the end
        $this->patchJson("/api/v1/admin/images/$c", ['position' => 8])->assertOk()->assertJsonPath('data.position', 3);
        $this->getJson("/api/v1/admin/products/{$this->product->id}")->assertJsonPath('data.images.*.id', [$a, $b, $c]);

        $this->patchJson("/api/v1/admin/images/$c", ['position' => 0, 'alt_ja' => ''])->assertJsonValidationErrors(['position', 'alt_ja']);
    }

    public function test_a_craft_has_a_limit_of_pictures(): void
    {
        config(['shop.max_images' => 1]);
        $this->upload()->assertCreated();

        $this->upload()->assertConflict()->assertJsonPath('message', 'This craft has the most pictures possible. Please delete one first.');
        $this->assertCount(2, Storage::disk('public')->allFiles());
    }

    public function test_files_are_deleted_with_their_picture_or_craft(): void
    {
        $id = $this->upload()->json('data.id');
        $this->upload();

        $this->deleteJson("/api/v1/admin/images/$id")->assertNoContent();
        $this->assertCount(2, Storage::disk('public')->allFiles());
        $this->deleteJson("/api/v1/admin/images/$id")->assertNotFound();

        $this->deleteJson("/api/v1/admin/products/{$this->product->id}")->assertNoContent();
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->postJson("/api/v1/admin/products/{$this->product->id}/images", $this->picture())->assertNotFound();
    }

    public function test_an_idea_has_one_picture(): void
    {
        $idea = ProductIdea::factory()->create(['name_en' => 'Wind chime']);
        $address = "/api/v1/admin/product-ideas/$idea->id/image";
        $this->getJson('/api/v1/product-ideas')->assertJsonPath('data.0.image', null);

        $first = $this->postJson($address, $this->picture())->assertOk()->json('data.image.url');
        $second = $this->postJson($address, $this->picture())->assertOk()->json('data.image.url');

        $this->assertNotSame($first, $second);
        $this->assertCount(2, Storage::disk('public')->allFiles());
        $this->getJson('/api/v1/product-ideas')->assertJsonPath('data.0.image.url', $second)->assertJsonPath('data.0.image.alt', 'Wind chime');

        $this->deleteJson($address)->assertNoContent();
        $this->assertSame([], Storage::disk('public')->allFiles());

        $this->postJson($address, $this->picture())->assertOk();
        $this->deleteJson("/api/v1/admin/product-ideas/$idea->id")->assertNoContent();
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_a_file_that_php_refuses_gets_a_translated_answer(): void
    {
        $this->call('POST', '/api/v1/admin/products/1/images', server: ['CONTENT_LENGTH' => 100_000_000, 'HTTP_ACCEPT_LANGUAGE' => 'ja'])
            ->assertStatus(413)->assertExactJson(['message' => 'ファイルが大きすぎます。']);
    }

    public function test_a_missing_picture_is_not_found(): void
    {
        $this->get('/storage/products/nothing.webp')->assertNotFound();
    }

    /** @return TestResponse<Response> */
    private function upload(?UploadedFile $file = null): TestResponse
    {
        return $this->postJson("/api/v1/admin/products/{$this->product->id}/images", $this->picture($file));
    }

    /** @return array<string, mixed> */
    private function picture(?UploadedFile $file = null): array
    {
        return ['image' => $file ?? UploadedFile::fake()->image('a.jpg', 500, 500), 'alt_en' => 'A scarf', 'alt_ja' => 'スカーフ'];
    }

    /** @return array{int, int, string} */
    private function sizeOf(string $path): array
    {
        $size = getimagesizefromstring((string) Storage::disk('public')->get($path));
        $this->assertIsArray($size);

        return [$size[0], $size[1], $size['mime']];
    }
}
