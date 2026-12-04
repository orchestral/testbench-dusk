<?php

namespace Orchestra\Testbench\Dusk;

use Orchestra\Testbench\Dusk\Exceptions\UnableToStartServer;
use Symfony\Component\Process\Process;

use function Orchestra\Sidekick\Filesystem\join_paths;
use function Orchestra\Sidekick\php_binary;
use function Orchestra\Testbench\defined_environment_variables;

/**
 * @internal
 */
class DuskServer
{
    /**
     * Process pointer reference.
     *
     * @var \Symfony\Component\Process\Process|null
     */
    protected $process;

    /**
     * Determine if the server process runs as the leader of its own process group.
     *
     * @var bool
     */
    protected $usesProcessGroup = false;

    /**
     * The process group ID of the running server and its workers, if any.
     *
     * @var int|null
     */
    protected ?int $processGroup = null;

    /**
     * Array of file pointers.
     *
     * @var array
     */
    protected $pipes;

    /**
     * Server host.
     *
     * @var string
     */
    protected $host;

    /**
     * Server port.
     *
     * @var int
     */
    protected $port;

    /**
     * Server process timeout.
     *
     * @var int
     */
    protected $timeout;

    /**
     * Laravel working path.
     *
     * @var string|null
     */
    protected $basePath = null;

    /**
     * Laravel working URL.
     *
     * @var string|null
     */
    protected $baseUrl = null;

    /**
     * List of local IPv6 hosts.
     *
     * @var array<int, string>
     */
    protected $localIpv6Hosts = ['::0', '[::0]'];

    /**
     * Construct a new server.
     *
     * @param  string  $host
     * @param  int  $port
     * @param  int  $timeout
     */
    public function __construct($host = '127.0.0.1', $port = 8001, $timeout = 6000)
    {
        $this->host = $host;
        $this->port = $port;
        $this->timeout = $timeout;
    }

    /**
     * Set Laravel working path.
     *
     * @param  string|null  $basePath
     * @param  string|null  $baseUrl
     * @return void
     */
    public function setLaravel(?string $basePath = null, ?string $baseUrl = null): void
    {
        $this->basePath = $basePath;
        $this->baseUrl = $baseUrl;
    }

    /**
     * Store some temp contents in a file for later use.
     *
     * @param  mixed  $content
     * @return void
     */
    public function stash($content): void
    {
        file_put_contents($this->temp(), json_encode($content));
    }

    /**
     * Prepare the path of the temp file for a particular server.
     *
     * @return string
     */
    protected function temp(): string
    {
        return join_paths(
            \dirname(__DIR__),
            'tmp',
            \sprintf('%s__%d', ! \in_array($this->host, $this->localIpv6Hosts) ? $this->host : 'localhost', $this->port),
        );
    }

    /**
     * Retrieve the contents of the relevant file.
     *
     * @param  string|null  $key
     * @return mixed
     */
    public function getStash(?string $key = null)
    {
        $content = json_decode((string) file_get_contents($this->temp()), true);

        return $key ? (isset($content[$key]) ? $content[$key] : null) : $content;
    }

    /**
     * Start a php server in a separate process.
     *
     * @return void
     *
     * @throws \Orchestra\Testbench\Dusk\Exceptions\UnableToStartServer
     */
    public function start(): void
    {
        $this->stop();
        $this->startServer();

        // We register the below, so if php is exited early, the child
        // process for the server is closed down, rather than left
        // hanging around for the user to close themselves.
        register_shutdown_function(function () {
            $this->stop();
        });
    }

    /**
     * Stop the php server.
     *
     * @return void
     */
    public function stop(): void
    {
        if (! isset($this->process)) {
            return;
        }

        // The process group is captured at start, since the process no longer reports its PID once
        // the server has exited, even if its workers are still running. It is cleared once used,
        // so a later stop (such as the shutdown handler) never signals a reused process group.
        $processGroup = $this->processGroup;
        $this->processGroup = null;

        // Signals sent to the server process are not forwarded to its workers. On SIGTERM the
        // workers are orphaned and keep the port bound, while on SIGINT the server waits on
        // its workers forever. So the whole process group is signaled, workers included.
        if (! \is_null($processGroup)) {
            @posix_kill(-$processGroup, SIGTERM);
        }

        $this->process->stop();

        if (! \is_null($processGroup)) {
            @posix_kill(-$processGroup, SIGKILL);

            $this->waitUntilServerWorkersStopped();
        }
    }

    /**
     * Wait until the PHP CLI server workers have released the port.
     *
     * Signals are delivered asynchronously and the workers are not children of this
     * process, so they cannot be waited on. Until every worker has exited, the port
     * remains bound and the next server started on it would be refused.
     *
     * @return void
     */
    protected function waitUntilServerWorkersStopped(): void
    {
        $deadline = hrtime(true) + 5_000_000_000;

        do {
            $socket = @fsockopen($this->host, $this->port, $errorNumber, $errorString, 0.1);

            if ($socket === false) {
                return;
            }

            fclose($socket);

            usleep(10_000);
        } while (hrtime(true) < $deadline);
    }

    /**
     * Stop the php server.
     *
     * @return void
     */
    public function restart(): void
    {
        $this->stop();
        $this->clearOutput();
        $this->startServer();
    }

    /**
     * Clear the php server output.
     *
     * No-op when output was disabled at start (the default), since
     * Symfony Process redirects those streams to /dev/null.
     *
     * @return void
     */
    public function clearOutput(): void
    {
        if (! isset($this->process) || $this->process->isOutputDisabled()) {
            return;
        }

        $this->process->clearOutput();
        $this->process->clearErrorOutput();
    }

    /**
     * Start the server. Execute the command and open a
     * pointer to it. Output is discarded: the built-in PHP
     * server logs every request to stderr, and if that pipe
     * is never drained it fills and blocks the server.
     *
     * @return void
     *
     * @throws \Orchestra\Testbench\Dusk\Exceptions\UnableToStartServer
     *
     * @see https://github.com/orchestral/testbench-dusk/issues/123
     */
    protected function startServer(): void
    {
        $this->guardServerStarting();

        $this->usesProcessGroup = $this->runsInProcessGroup();

        $this->process = new Process(
            command: $this->prepareCommand(),
            cwd: join_paths($this->basePath(), 'public'),
            env: array_merge(defined_environment_variables(), [
                'APP_BASE_PATH' => $this->basePath(),
                'APP_URL' => $this->baseUrl(),
                'APP_ENV' => 'testing',
            ]),
            timeout: $this->timeout
        );

        // Discard stdout/stderr so the OS pipe cannot fill and hang php -S
        // mid-suite when request log volume exceeds the pipe buffer.
        $this->process->disableOutput();

        $this->process->start();

        $this->processGroup = $this->usesProcessGroup ? $this->process->getPid() : null;
    }

    /**
     * Verify that there isn't an existing server on the host and port
     * that we want to use.  Sometimes a server can be left oped when
     * PHP drops out, or the user may have another service running.
     *
     * @return void
     *
     * @throws \Orchestra\Testbench\Dusk\Exceptions\UnableToStartServer
     */
    protected function guardServerStarting()
    {
        /** @var resource|null $socket */
        $socket = rescue(function () {
            $errorNumber = 0;
            $errorString = '';
            $timeout = 1;

            return @fsockopen($this->host, $this->port, $errorNumber, $errorString, $timeout);
        }, null, false);

        if ($socket) {
            fclose($socket);
            throw new UnableToStartServer($this->host.':'.$this->port);
        }
    }

    /**
     * Prepare the command for starting the PHP server.
     *
     * @return array
     */
    protected function prepareCommand(): array
    {
        $command = [
            php_binary(),
            '-S',
            \sprintf('%s:%s', $this->host, $this->port),
            join_paths(__DIR__, 'server.php'),
            '-t',
            join_paths($this->basePath(), 'public'),
        ];

        if (! $this->runsInProcessGroup()) {
            return $command;
        }

        // The server is started as the leader of its own process group so it and its workers
        // can be signaled at once. The wrapper replaces itself with the server, so the PID
        // reported by the process is both the server's PID and its process group's ID.
        return [
            php_binary(),
            '-r',
            'posix_setpgid(0, 0); pcntl_exec($argv[1], array_slice($argv, 2)); exit(1);',
            '--',
            ...$command,
        ];
    }

    /**
     * Get the number of PHP CLI server workers, if configured.
     *
     * @return int|null
     */
    protected function serverWorkers(): ?int
    {
        $workers = $_SERVER['PHP_CLI_SERVER_WORKERS'] ?? $_ENV['PHP_CLI_SERVER_WORKERS'] ?? getenv('PHP_CLI_SERVER_WORKERS');

        $workers = filter_var($workers, FILTER_VALIDATE_INT);

        return \is_int($workers) && $workers > 1 ? $workers : null;
    }

    /**
     * Determine if the PHP CLI server workers can be stopped along with the server process.
     *
     * @return bool
     */
    protected function canManageServerWorkers(): bool
    {
        return ! windows_os()
            && \extension_loaded('pcntl')
            && \extension_loaded('posix');
    }

    /**
     * Determine if the server process should run in its own process group.
     *
     * @return bool
     */
    protected function runsInProcessGroup(): bool
    {
        return ! \is_null($this->serverWorkers()) && $this->canManageServerWorkers();
    }

    /**
     * Figure out the path to the laravel application path for Testbench purposes.
     *
     * @return string
     */
    public function basePath(): string
    {
        return $this->basePath ?? default_skeleton_path();
    }

    /**
     * Figure out the path to the laravel application URL for testbench purposes.
     *
     * @return string
     */
    public function baseUrl(): string
    {
        return $this->baseUrl ?? \sprintf('http://%s:%d', $this->host, $this->port);
    }

    /**
     * Get the current process.
     *
     * @return \Symfony\Component\Process\Process|null
     */
    public function getProcess()
    {
        return $this->process;
    }
}
