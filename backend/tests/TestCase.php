<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

abstract class TestCase extends BaseTestCase
{
    /**
     * Send the access token of a login or registration with the next requests.
     *
     * @param  TestResponse<Response>  $response
     */
    protected function useToken(TestResponse $response): static
    {
        $this->forgetLogin();

        return $this->withToken($response->json('data.access_token'));
    }

    /**
     * All requests of a test share one application, which remembers who logged in.
     * A real request always starts from nothing.
     */
    protected function forgetLogin(): void
    {
        auth()->forgetGuards();
        $this->app->forgetInstance('tymon.jwt');
        $this->app->forgetInstance('tymon.jwt.auth');
        $this->withoutToken();
    }
}
