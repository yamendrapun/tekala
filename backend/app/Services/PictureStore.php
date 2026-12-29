<?php

namespace App\Services;

use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Saves uploaded pictures in two sizes. Every picture is drawn again and saved as WebP.
 * This makes it small, and leaves out everything that isn't the picture itself, such as
 * the place where a phone took it.
 */
class PictureStore
{
    // The longest side in pixels: for the page of a craft, and for lists
    private const int LARGE = 1600;

    private const int SMALL = 600;

    /**
     * @param  string  $file  Where the uploaded file is on this computer
     * @return string|null The path to save in the database, or null if this isn't a picture
     */
    public function save(string $file, string $folder): ?string
    {
        // Broken files give a warning, which would become an error page
        $picture = @imagecreatefromstring((string) file_get_contents($file));

        if ($picture === false) {
            return null;
        }

        // A new name each time, so that browsers never show an old picture from their cache
        $path = $folder.'/'.Str::lower((string) Str::ulid()).'.webp';
        $large = $this->upright($this->shrink($picture, self::LARGE), $file);

        $this->put($path, $large);
        $this->put(self::small($path), $this->shrink($large, self::SMALL));

        return $path;
    }

    /** @param  string|list<string>  $paths */
    public function delete(string|array $paths): void
    {
        foreach ((array) $paths as $path) {
            Storage::disk('public')->delete([$path, self::small($path)]);
        }
    }

    /** @return array{url: string, small_url: string} */
    public static function urls(string $path): array
    {
        return [
            'url' => Storage::disk('public')->url($path),
            'small_url' => Storage::disk('public')->url(self::small($path)),
        ];
    }

    /** products/abc.webp becomes products/abc-small.webp */
    private static function small(string $path): string
    {
        return Str::replaceLast('.', '-small.', $path);
    }

    private function put(string $path, GdImage $picture): void
    {
        // Online storage may only answer "false" when something goes wrong
        if (! Storage::disk('public')->put($path, $this->webp($picture))) {
            throw new RuntimeException('The picture could not be saved.');
        }
    }

    private function shrink(GdImage $picture, int $longestSide): GdImage
    {
        $width = imagesx($picture);
        $height = imagesy($picture);
        $scale = min(1, $longestSide / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $result = imagecreatetruecolor($newWidth, $newHeight);
        // White behind transparent parts, which would be black otherwise
        imagefill($result, 0, 0, (int) imagecolorallocate($result, 255, 255, 255));
        imagecopyresampled($result, $picture, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $result;
    }

    /**
     * A phone saves every photo in the same direction and only notes how it was held.
     */
    private function upright(GdImage $picture, string $file): GdImage
    {
        $notes = @exif_read_data($file);
        $angle = match ($notes['Orientation'] ?? 1) {
            3 => 180,
            6 => 270,
            8 => 90,
            default => 0,
        };

        return $angle === 0 ? $picture : (imagerotate($picture, $angle, 0) ?: $picture);
    }

    private function webp(GdImage $picture): string
    {
        ob_start();
        $isSaved = imagewebp($picture, null, 82);
        $content = (string) ob_get_clean();

        return $isSaved && $content !== '' ? $content : throw new RuntimeException('The picture could not be saved as WebP.');
    }
}
