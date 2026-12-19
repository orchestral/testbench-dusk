<?php

namespace Orchestra\Testbench\Dusk\Tests\Unit;

use Orchestra\Testbench\Dusk\DuskServer;
use Orchestra\Testbench\Dusk\Exceptions\UnableToStartServer;
use Orchestra\Testbench\Dusk\Testing\DuskServerInspector;
use PHPUnit\Framework\Attributes\RequiresOperatingSystem;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class DuskServerTest extends TestCase
{
    /** @test */
    #[Test]
    public function it_provides_the_laravel_public_directory()
    {
        $this->assertEquals(
            realpath(__DIR__.'/../../laravel'),
            (new DuskServer)->basePath()
        );
    }

    /** @test */
    #[Test]
    public function it_provides_the_laravel_public_directory_from_custom_location()
    {
        $server = new DuskServer;
        $server->setLaravel(basePath: '/dir/project/laravel');

        $this->assertEquals(
            '/dir/project/laravel',
            $server->basePath()
        );
    }

    /** @test */
    #[Test]
    public function it_fails_when_there_is_a_server_on_the_host_and_port_already()
    {
        $a = new DuskServerInspector(new DuskServer);
        $b = new DuskServerInspector(new DuskServer);

        $a->start();

        try {
            $b->start();
        } catch (UnableToStartServer $e) {
            $a->stop();

            $this->assertStringContainsString('A server is already running', $e->getMessage());

            return;
        }

        $a->stop();
        $b->stop();

        $this->fail('A server existed but we tried to set a new one up anyway');
    }

    /** @test */
    #[Test]
    public function it_disables_process_output_so_the_server_pipe_cannot_fill()
    {
        $inspector = new DuskServerInspector(new DuskServer);
        $inspector->start();

        try {
            $process = $inspector->server->getProcess();

            $this->assertNotNull($process);
            $this->assertTrue(
                $process->isOutputDisabled(),
                'Server process must discard stdout/stderr so php -S cannot block when the pipe fills'
            );

            // clearOutput must remain safe when output is disabled (called from tearDown).
            $inspector->server->clearOutput();
            $this->assertTrue($inspector->isRunning());
        } finally {
            $inspector->stop();
        }
    }

    /**
     * @test
     *
     * @requires extension pcntl
     * @requires extension posix
     * @requires OS Linux|Darwin
     */
    #[Test]
    #[RequiresPhpExtension('pcntl')]
    #[RequiresPhpExtension('posix')]
    #[RequiresOperatingSystem('Linux|Darwin')]
    public function it_stops_php_cli_server_workers_along_with_the_server()
    {
        $_SERVER['PHP_CLI_SERVER_WORKERS'] = '3';

        $inspector = new DuskServerInspector($server = new DuskServer);

        try {
            $inspector->start();

            $processGroup = $server->getProcess()->getPid();

            $this->assertSame($processGroup, posix_getpgid($processGroup), 'Server must lead its own process group');
            // The server accepts connections as soon as it listens, which can be before every worker has forked.
            $this->assertCount(4, $this->waitForProcessesInGroup($processGroup, 4), 'Expected the server and its 3 workers');

            $inspector->stop();

            $this->assertSame([], $this->processesInGroup($processGroup), 'Workers were left running after the server stopped');
        } finally {
            unset($_SERVER['PHP_CLI_SERVER_WORKERS']);

            $server->stop();
        }
    }

    /**
     * Wait until the given process group has the expected number of running processes.
     *
     * @return array<int, int>
     */
    protected function waitForProcessesInGroup(int $processGroup, int $expected): array
    {
        $deadline = hrtime(true) + 5_000_000_000;

        do {
            $processes = $this->processesInGroup($processGroup);

            if (\count($processes) >= $expected) {
                return $processes;
            }

            usleep(50_000);
        } while (hrtime(true) < $deadline);

        return $processes;
    }

    /**
     * Get the PIDs of running processes in the given process group.
     *
     * @return array<int, int>
     */
    protected function processesInGroup(int $processGroup): array
    {
        exec('ps -A -o pid= -o pgid= -o stat=', $lines);

        return collect($lines)
            ->map(static fn ($line) => preg_split('/\s+/', trim($line)))
            ->filter(static fn ($columns) => (int) $columns[1] === $processGroup && ! str_starts_with($columns[2], 'Z'))
            ->map(static fn ($columns) => (int) $columns[0])
            ->values()
            ->all();
    }

    /** @test */
    #[Test]
    public function an_early_exit_does_not_leave_an_orphan_server()
    {
        switch ($pid = pcntl_fork()) {
            case -1:
                $this->fail('Process fork failed when testing for an orphan server');
                break;
            case 0:
                // @child
                // We have everything from the script so far available
                // So create a server and exit (to simluate a dd() or similar in a test)
                // Once complete, the parent can check for the orpahn server.
                (new DuskServerInspector($server = new DuskServer))->start();
                exit();
                break;
            default:
                // @parent
                pcntl_waitpid($pid, $status);
                $server = new DuskServer;
                $inspector = new DuskServerInspector($server);
                $started = false;

                try {
                    $inspector->start();
                    $started = true;
                    $this->assertTrue(true, 'We did not end up with an orphan server');
                } catch (UnableToStartServer $e) {
                    $this->fail('There was an orphan server. You\'ll need to remove it manually.');
                } finally {
                    $inspector->stop();
                }
                break;
        }
    }
}
