<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class StatusController extends Controller
{
    /**
     * Show that the API works and can reach its database.
     */
    public function __invoke(): JsonResponse
    {
        DB::select('SELECT 1');

        return response()->json([
            'data' => [
                'name' => config('app.name'),
                'status' => 'ok',
                'locale' => app()->getLocale(),
                // The website then says that everything is deleted at night
                'is_demo' => config()->boolean('shop.demo'),
            ],
        ]);
    }
}
