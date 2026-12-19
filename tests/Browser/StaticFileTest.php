<?php

namespace Orchestra\Testbench\Dusk\Tests\Browser;

use Illuminate\Filesystem\Filesystem;
use Laravel\Dusk\Browser;
use Orchestra\Testbench\Dusk\TestCase;
use PHPUnit\Framework\Attributes\Test;

class StaticFileTest extends TestCase
{
    /** {@inheritDoc} */
    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        $filesystem = new Filesystem;

        $filesystem->put(public_path('testbench-dusk-static.txt'), 'Hello from a static file');

        $this->beforeApplicationDestroyed(static function () use ($filesystem) {
            $filesystem->delete(public_path('testbench-dusk-static.txt'));
        });
    }

    /** {@inheritDoc} */
    #[\Override]
    protected function defineRoutes($router)
    {
        $router->get('testbench-dusk-static.txt', ['uses' => static fn () => 'Hello from Laravel']);
        $router->get('hello', ['uses' => static fn () => 'hello world']);
    }

    /** @test */
    #[Test]
    public function it_serves_existing_files_from_the_public_path()
    {
        $this->browse(static fn (Browser $browser) => $browser
            ->visit('testbench-dusk-static.txt')
            ->assertSee('Hello from a static file')
            ->assertDontSee('Hello from Laravel')
        );
    }

    /** @test */
    #[Test]
    public function it_routes_other_requests_to_laravel()
    {
        $this->browse(static fn (Browser $browser) => $browser
            ->visit('hello')
            ->assertSee('hello world')
        );
    }
}
