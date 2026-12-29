<?php

use App\Models\RefreshToken;
use Illuminate\Support\Facades\Schedule;

// Deletes refresh tokens that nobody can use any more
Schedule::command('model:prune', ['--model' => [RefreshToken::class]])->daily();

// Deletes links to a new password that are too old
Schedule::command('auth:clear-resets')->daily();

// Only in the live demo: deletes what visitors left, at night in Japan
Schedule::command('demo:reset')
    ->dailyAt('04:00')
    ->timezone('Asia/Tokyo')
    ->when(fn (): bool => config()->boolean('shop.demo'));

// Gives the crafts of unpaid orders back to other customers
Schedule::command('orders:cancel-expired')->everyMinute()->withoutOverlapping();

// Sends the emails that wait in the queue. This way the shop needs no second program
// that always runs.
Schedule::command('queue:work', ['--stop-when-empty', '--max-time=50'])
    ->everyMinute()
    ->withoutOverlapping(5)
    ->runInBackground();
