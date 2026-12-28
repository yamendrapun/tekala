<?php

use App\Models\RefreshToken;
use Illuminate\Support\Facades\Schedule;

// Deletes refresh tokens that nobody can use any more
Schedule::command('model:prune', ['--model' => [RefreshToken::class]])->daily();
