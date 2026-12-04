<?php

namespace Orchestra\Testbench\Dusk\Tests\Browser;

use Laravel\Dusk\Browser;
use Orchestra\Testbench\Dusk\TestCase;
use PHPUnit\Framework\Attributes\Test;

class ProcessIsolationTest extends TestCase
{
    /**
     * Number of times the application has been booted in the current process.
     */
    public static int $boots = 0;

    /** {@inheritDoc} */
    #[\Override]
    protected function defineRoutes($router)
    {
        static::$boots++;

        $router->get('boots', ['uses' => static fn () => \sprintf('Booted %d time(s)', static::$boots)]);
        $router->get('terminate', ['uses' => static function () {
            exit(0);
        }]);
    }

    #[Test]
    public function it_does_not_share_static_state_between_requests()
    {
        $this->browse(static fn (Browser $browser) => $browser
            ->visit('boots')
            ->assertSee('Booted 1 time(s)')
            ->visit('boots')
            ->assertSee('Booted 1 time(s)')
        );
    }

    #[Test]
    public function it_keeps_serving_after_a_request_terminates_the_process()
    {
        $this->browse(static fn (Browser $browser) => $browser
            ->visit('terminate')
            ->visit('boots')
            ->assertSee('Booted 1 time(s)')
        );
    }
}
