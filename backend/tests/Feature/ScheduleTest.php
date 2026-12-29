<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Schedule as ScheduleFacade;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    public function test_a_normal_shop_sends_emails_and_cancels_orders_every_minute(): void
    {
        $jobs = $this->jobs(['shop.demo' => false, 'queue.default' => 'database']);

        $this->assertSame('* * * * *', $jobs['queue:work']);
        $this->assertSame('* * * * *', $jobs['orders:cancel-expired']);
        $this->assertArrayNotHasKey('demo:reset', $jobs);
    }

    /** A server that sleeps wakes up for each job, and costs money while it is awake. */
    public function test_the_live_demo_can_sleep(): void
    {
        $jobs = $this->jobs(['shop.demo' => true, 'queue.default' => 'deferred']);

        $this->assertArrayNotHasKey('queue:work', $jobs);
        $this->assertSame('0 4 * * *', $jobs['demo:reset']);

        foreach ($jobs as $name => $time) {
            $this->assertStringStartsWith('0 ', $time, "$name runs more than once an hour");
        }
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, string> When each command runs
     */
    private function jobs(array $config): array
    {
        config($config);
        $this->app->instance(Schedule::class, $schedule = new Schedule);
        ScheduleFacade::clearResolvedInstances();
        require base_path('routes/console.php');

        return collect($schedule->events())
            ->mapWithKeys(fn (Event $event): array => [
                (string) preg_replace('/^.*artisan\W+([\w:-]+).*$/', '$1', (string) $event->command) => $event->expression,
            ])
            ->all();
    }
}
