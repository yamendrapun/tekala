<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class PhotoCreditController extends Controller
{
    private const array LICENSE_URLS = [
        'CC0' => 'https://creativecommons.org/publicdomain/zero/1.0/',
        'Public domain' => 'https://creativecommons.org/publicdomain/mark/1.0/',
        'Unsplash License' => 'https://unsplash.com/license',
        'Pexels License' => 'https://www.pexels.com/license/',
    ];

    /**
     * The photographers and licences of the demo photos. Many licences ask to name them.
     */
    public function __invoke(): JsonResponse
    {
        $credits = [];

        foreach (require database_path('data/photos.php') as $photo) {
            $credits[] = [
                'description' => $photo['alt_'.app()->getLocale()],
                'title' => $photo['title'],
                'author' => $photo['author'],
                'license' => $photo['license'],
                'license_url' => self::LICENSE_URLS[$photo['license']] ?? $this->licenseUrl($photo['license']),
                'source_url' => $photo['source_url'],
            ];
        }

        return response()->json(['data' => $credits]);
    }

    /** CC BY-SA 4.0 becomes https://creativecommons.org/licenses/by-sa/4.0/ */
    private function licenseUrl(string $license): string
    {
        [, $kind, $version] = explode(' ', strtolower($license));

        return "https://creativecommons.org/licenses/$kind/$version/";
    }
}
