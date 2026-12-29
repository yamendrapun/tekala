<?php

namespace App\Console\Commands;

use App\Actions\ResetDemo as ResetDemoAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('demo:reset')]
#[Description('Delete what visitors left in the live demo. Refuses to run without DEMO_MODE')]
class ResetDemo extends Command
{
    public function handle(ResetDemoAction $resetDemo): int
    {
        if (! config()->boolean('shop.demo')) {
            $this->error('This is only for the live demo. DEMO_MODE is off, so nothing was deleted.');

            return self::FAILURE;
        }

        foreach ($resetDemo->handle() as $what => $count) {
            $this->info("Deleted $count $what");
        }

        return self::SUCCESS;
    }
}
