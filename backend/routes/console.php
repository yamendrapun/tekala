<?php

use App\Models\RefreshToken;
use Illuminate\Support\Facades\Schedule;

// Deletes refresh tokens that nobody can use any more
Schedule::command('model:prune', ['--model' => [RefreshToken::class]])->daily();

// Gives the crafts of unpaid orders back to other customers
Schedule::command('orders:cancel-expired')->everyMinute()->withoutOverlapping();
