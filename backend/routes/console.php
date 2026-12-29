<?php

use App\Models\RefreshToken;
use Illuminate\Support\Facades\Schedule;

// Deletes refresh tokens that nobody can use any more
Schedule::command('model:prune', ['--model' => [RefreshToken::class]])->daily();

// Deletes links to a new password that are too old
Schedule::command('auth:clear-resets')->daily();

// Gives the crafts of unpaid orders back to other customers. The server of the live demo
// sleeps when nobody is there, and every job wakes it up, so there it runs less often.
$cancelExpired = Schedule::command('orders:cancel-expired')->withoutOverlapping();
config()->boolean('shop.demo') ? $cancelExpired->hourly() : $cancelExpired->everyMinute();

// Deletes what visitors left in the live demo, at night in Japan
if (config()->boolean('shop.demo')) {
    Schedule::command('demo:reset')->dailyAt('04:00')->timezone('Asia/Tokyo');
}

// Sends the emails that wait in the queue. This way the shop needs no second program
// that always runs. With QUEUE_CONNECTION=deferred, nothing waits.
if (config('queue.default') === 'database') {
    Schedule::command('queue:work', ['--stop-when-empty', '--max-time=50'])
        ->everyMinute()
        ->withoutOverlapping(5)
        ->runInBackground();
}
