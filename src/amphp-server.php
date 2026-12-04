<?php

use Amp\ByteStream\ReadableResourceStream;
use Amp\Http\Server\DefaultErrorHandler;
use Amp\Http\Server\FormParser\FormParser;
use Amp\Http\Server\Middleware;
use Amp\Http\Server\Request as AmpRequest;
use Amp\Http\Server\RequestHandler;
use Amp\Http\Server\RequestHandler\ClosureRequestHandler;
use Amp\Http\Server\Response as AmpResponse;
use Amp\Http\Server\SocketHttpServer;
use Amp\Socket\InternetAddress;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Orchestra\Testbench\Dusk\DuskServer;
use Psr\Log\NullLogger;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Mime\MimeTypes;

use function Amp\ByteStream\buffer;
use function Amp\Http\Server\FormParser\parseContentBoundary;
use function Amp\Http\Server\Middleware\stackMiddleware;
use function Amp\trapSignal;
use function Orchestra\Sidekick\Filesystem\join_paths;
use function Orchestra\Testbench\Dusk\default_skeleton_path;

// Long running server based on `amphp/http-server`. Similar to `server.php`,
// the application is reconstructed on every request (in a forked process when
// available) based on the calling Test Class, so the server always reflects
// the latest stash.

require is_file(__DIR__.'/../vendor/autoload.php')
    ? __DIR__.'/../vendor/autoload.php'
    : __DIR__.'/../../../autoload.php';

define('LARAVEL_START', microtime(true));

$input = new ArgvInput;

$host = $input->hasParameterOption('--host') ? $input->getParameterOption('--host') : '127.0.0.1';
$port = $input->hasParameterOption('--port') ? (int) $input->getParameterOption('--port') : 8001;

// The base path is provided by `DuskServer`, so static files can be served
// without building the application.
$basePath = ($_SERVER['APP_BASE_PATH'] ?? getenv('APP_BASE_PATH')) ?: default_skeleton_path();

/**
 * Build a fresh application for the request (like `server.php` does with the PHP
 * built-in web server), so the latest stash (including `beforeServingApplication()`
 * tweaks) is always applied, then handle it.
 *
 * @return array{0: int, 1: array<string, array<int, string|null>|string>, 2: string}
 */
$handleLaravelRequest = static function (Request $request, string $host, int $port): array {
    $app = DuskServer::laravel(host: $host, port: $port);

    $kernel = $app->make(Kernel::class);
    $response = $kernel->handle($request);

    if ($response instanceof BinaryFileResponse || $response instanceof StreamedResponse) {
        ob_start();
        $response->sendContent();
        $body = (string) ob_get_clean();
    } else {
        $body = (string) $response->getContent();
    }

    $headers = [];

    foreach ($response->headers->allPreserveCaseWithoutCookies() as $name => $values) {
        $headers[$name] = $values;
    }

    $headers['set-cookie'] = array_map(static fn ($cookie) => (string) $cookie, $response->headers->getCookies());

    if ($headers['set-cookie'] === []) {
        unset($headers['set-cookie']);
    }

    unset($headers['Content-Length'], $headers['Transfer-Encoding']);

    $kernel->terminate($request, $response);

    $app->flush();

    return [$response->getStatusCode(), $headers, $body];
};

/**
 * Run the callback in a forked child process and return its result.
 *
 * Packages commonly keep registries in static properties (e.g. Nova's tools and
 * dashboards) which are appended to every time the application boots. With the
 * PHP built-in web server every request is a fresh process, so the same isolation
 * is needed here or that state keeps growing for the lifetime of the server. A
 * fatal error or `exit()` in the child also no longer takes the server down.
 *
 * Falls back to running in-process when `pcntl` and `posix` are unavailable
 * (e.g. on Windows), where nothing after the request body has been buffered
 * suspends the fiber, so concurrent requests can't swap global state mid-request.
 *
 * @param  \Closure():array{0: int, 1: array<string, array<int, string|null>|string>, 2: string}  $callback
 * @return array{0: int, 1: array<string, array<int, string|null>|string>, 2: string}
 */
$runInIsolation = static function (Closure $callback): array {
    $failure = static fn (string $message): array => [500, ['content-type' => 'text/plain; charset=utf-8'], $message];

    if (! function_exists('pcntl_fork') || ! function_exists('posix_kill')) {
        return $callback();
    }

    $sockets = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);

    if ($sockets === false) {
        return $callback();
    }

    [$parentSocket, $childSocket] = $sockets;

    $pid = pcntl_fork();

    if ($pid === -1) {
        fclose($parentSocket);
        fclose($childSocket);

        return $callback();
    }

    if ($pid === 0) {
        fclose($parentSocket);

        $send = static function (array $result) use ($childSocket): void {
            $payload = serialize($result);

            while ($payload !== '' && ($written = fwrite($childSocket, $payload)) !== false && $written > 0) {
                $payload = substr($payload, $written);
            }

            fclose($childSocket);
        };

        // Only reached when the request ends the process before a response is
        // sent (e.g. a fatal error or `exit()`), since the child is otherwise
        // killed below without running shutdown functions.
        register_shutdown_function(static function () use ($send, $failure): void {
            $error = error_get_last();

            $send($failure(
                $error !== null
                    ? sprintf('%s in %s:%d', $error['message'], $error['file'], $error['line'])
                    : 'The request terminated the server process before sending a response.'
            ));
        });

        try {
            $result = $callback();
        } catch (Throwable $exception) {
            $result = $failure((string) $exception);
        }

        $send($result);

        // Exit immediately, without running destructors or shutdown functions
        // inherited from the server process (e.g. the event loop and sockets).
        posix_kill(posix_getpid(), SIGKILL);
    }

    fclose($childSocket);

    try {
        $payload = buffer(new ReadableResourceStream($parentSocket));
    } finally {
        pcntl_waitpid($pid, $status);
    }

    $result = $payload !== '' ? unserialize($payload, ['allowed_classes' => false]) : false;

    return is_array($result)
        ? $result
        : $failure('The server process exited without sending a response.');
};

$handler = new ClosureRequestHandler(function (AmpRequest $ampRequest) use ($basePath, $host, $port, $handleLaravelRequest, $runInIsolation): AmpResponse {
    $uri = $ampRequest->getUri();
    $path = urldecode($uri->getPath());

    // Emulation of mod_rewrite, serve existing files from the public path.
    // The path is checked segment by segment instead of using `realpath()`,
    // so symlinked directories (e.g. `public/vendor/{package}` created by
    // `package:sync-skeleton`) are served while traversal is still rejected.
    $segments = array_values(array_filter(
        explode('/', str_replace('\\', '/', $path)),
        static fn (string $segment) => $segment !== '' && $segment !== '.',
    ));

    $file = $segments !== [] && ! in_array('..', $segments, true) && ! str_contains($path, "\0")
        ? join_paths($basePath, 'public', ...$segments)
        : false;

    if ($file !== false && is_file($file) && pathinfo($file, PATHINFO_EXTENSION) !== 'php') {
        return new AmpResponse(
            headers: [
                'content-type' => (new MimeTypes)->getMimeTypes(pathinfo($file, PATHINFO_EXTENSION))[0] ?? 'application/octet-stream',
            ],
            body: (string) file_get_contents($file),
        );
    }

    $content = $ampRequest->getBody()->buffer();
    $method = strtoupper($ampRequest->getMethod());
    $contentType = $ampRequest->getHeader('content-type') ?? '';

    $server = [
        'SERVER_NAME' => $host,
        'SERVER_PORT' => $port,
        'HTTP_HOST' => $ampRequest->getHeader('host') ?? sprintf('%s:%d', $host, $port),
        'REMOTE_ADDR' => $ampRequest->getClient()->getRemoteAddress()->toString(),
        'REQUEST_URI' => $uri->getPath().($uri->getQuery() !== '' ? '?'.$uri->getQuery() : ''),
        'QUERY_STRING' => $uri->getQuery(),
        'CONTENT_TYPE' => $ampRequest->getHeader('content-type') ?? '',
        'CONTENT_LENGTH' => (string) strlen($content),
    ];

    foreach ($ampRequest->getHeaders() as $name => $values) {
        $server['HTTP_'.strtoupper(str_replace('-', '_', $name))] = implode(', ', $values);
    }

    $cookies = [];

    foreach (explode(';', $ampRequest->getHeader('cookie') ?? '') as $pair) {
        [$name, $value] = array_pad(explode('=', trim($pair), 2), 2, '');

        if ($name !== '') {
            $cookies[urldecode($name)] = urldecode($value);
        }
    }

    $parameters = [];
    $files = [];
    $temporaryFiles = [];

    if (! in_array($method, ['GET', 'HEAD'])) {
        $boundary = parseContentBoundary($contentType);

        if ($boundary === '') {
            parse_str($content, $parameters);
        } elseif ($boundary !== null) {
            // Emulate PHP's `$_POST` and `$_FILES` population for `multipart/form-data` requests.
            $form = (new FormParser)->parseMultipartBody($content, $boundary);

            $query = [];

            foreach ($form->getValues() as $name => $values) {
                foreach ($values as $value) {
                    $query[] = rawurlencode($name).'='.rawurlencode($value);
                }
            }

            parse_str(implode('&', $query), $parameters);

            $query = [];
            $uploads = [];

            foreach ($form->getFiles() as $name => $bufferedFiles) {
                foreach ($bufferedFiles as $bufferedFile) {
                    if ($bufferedFile->getName() === '' && $bufferedFile->isEmpty()) {
                        continue;
                    }

                    $temporaryFiles[] = $path = (string) tempnam(sys_get_temp_dir(), 'testbench-dusk-');
                    file_put_contents($path, $bufferedFile->getContents());

                    $placeholder = sprintf('__testbench_dusk_file_%d__', count($uploads));
                    $uploads[$placeholder] = new UploadedFile($path, $bufferedFile->getName(), $bufferedFile->getMimeType(), UPLOAD_ERR_OK, true);
                    $query[] = rawurlencode($name).'='.$placeholder;
                }
            }

            parse_str(implode('&', $query), $files);

            array_walk_recursive($files, static function (&$value) use ($uploads) {
                $value = $uploads[$value] ?? null;
            });
        }
    }

    $request = Request::create(
        (string) $uri->withScheme('http')->withHost($host)->withPort($port),
        $method,
        $parameters,
        $cookies,
        $files,
        $server,
        $content,
    );

    try {
        [$status, $headers, $body] = $runInIsolation(
            static fn () => $handleLaravelRequest($request, $host, $port),
        );
    } finally {
        foreach ($temporaryFiles as $temporaryFile) {
            @unlink($temporaryFile);
        }
    }

    return new AmpResponse(status: $status, headers: $headers, body: $body);
});

$logger = new NullLogger;
$errorHandler = new DefaultErrorHandler;
$httpServer = SocketHttpServer::createForDirectAccess($logger);
$httpServer->expose(new InternetAddress($host, max(0, min(65535, $port))));

// Close every connection (like the PHP built-in server does) so browsers never
// reuse a stale keep-alive socket after the server has been restarted.
$closeConnection = new class implements Middleware
{
    #[\Override]
    public function handleRequest(AmpRequest $request, RequestHandler $requestHandler): AmpResponse
    {
        $response = $requestHandler->handleRequest($request);
        $response->setHeader('connection', 'close');

        return $response;
    }
};

// $httpServer->start($handler, $errorHandler);
$httpServer->start(stackMiddleware($handler, $closeConnection), $errorHandler);

trapSignal([SIGINT, SIGTERM]);

$httpServer->stop();
