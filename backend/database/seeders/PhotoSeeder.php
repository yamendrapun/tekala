<?php

namespace Database\Seeders;

use App\Actions\ProductIdeas\ChangeIdeaPicture;
use App\Actions\Products\AddProductImage;
use App\Models\Product;
use App\Models\ProductIdea;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;

class PhotoSeeder extends Seeder
{
    /**
     * Can run again at any time. Crafts and ideas that have a picture already are left alone.
     */
    public function run(AddProductImage $addImage, ChangeIdeaPicture $changePicture): void
    {
        foreach (require database_path('data/photos.php') as $name => $photo) {
            // The same way as a picture that the admin uploads
            $file = new UploadedFile(database_path("photos/$name.webp"), "$name.webp", test: true);

            $product = Product::where('slug', $name)->doesntHave('images')->first();

            if ($product !== null) {
                $addImage->handle($product->id, $file, Arr::only($photo, ['alt_en', 'alt_ja']));
            }

            $idea = isset($photo['idea'])
                ? ProductIdea::where('name_en', $photo['idea'])->whereNull('image_path')->first()
                : null;

            if ($idea !== null) {
                $changePicture->handle($idea->id, $file);
            }
        }
    }
}
