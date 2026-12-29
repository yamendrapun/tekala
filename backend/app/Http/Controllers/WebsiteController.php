<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class WebsiteController extends Controller
{
    /**
     * Online, Laravel delivers the finished React website, so that one server is enough.
     * React itself then finds the right page for the address. "composer website" builds it.
     */
    public function __invoke(): Response
    {
        $file = config()->string('shop.website');

        // During development, Vite delivers the website
        abort_unless(is_file($file), 404);

        // Always asked for again, because it names the files of the newest version
        return response((string) file_get_contents($file), headers: [
            'Content-Type' => 'text/html; charset=utf-8',
            'Cache-Control' => 'no-cache',
        ]);
    }
}
