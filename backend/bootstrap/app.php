<?php

use App\Http\Controllers\WebsiteController;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        apiPrefix: 'api/v1',
        // Every other address is a page of the website, but a missing file is a 404
        then: fn () => Route::get('{page?}', WebsiteController::class)
            ->where('page', '(?!(api|assets|storage)(/|$))[^.]*'),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // For all addresses, so that a 404 is in the right language too. First, because Laravel
        // refuses a file that is too large before anything else.
        $middleware->prepend(SetLocale::class);
        $middleware->throttleApi();
        // There is no login page to send anybody to
        $middleware->redirectGuestsTo(fn (): null => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // This is only an API, so an error is never an HTML page
        $exceptions->shouldRenderJsonWhen(fn (): bool => true);

        // Laravel has these messages only in English
        $exceptions->respond(function (Response $response): Response {
            $message = 'errors.'.$response->getStatusCode();

            if ($response instanceof JsonResponse && Lang::has($message)) {
                $response->setData(['message' => __($message)]);
            }

            return $response;
        });
    })->create();
