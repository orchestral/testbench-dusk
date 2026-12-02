<?php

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

use function Amp\Http\Server\FormParser\parseContentBoundary;
use function Amp\Http\Server\Middleware\stackMiddleware;
use function Amp\trapSignal;
use function Orchestra\Sidekick\Filesystem\join_paths;
use function Orchestra\Testbench\Dusk\default_skeleton_path;

// Long running server based on `amphp/http-server`. Similar to `server.php`,
// the application is reconstructed on every request based on the calling
// Test Class, so the server always reflects the latest stash.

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

$handler = new ClosureRequestHandler(function (AmpRequest $ampRequest) use ($basePath, $host, $port): AmpResponse {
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

    // Build a fresh application for every request (like `server.php` does with
    // the PHP built-in web server), so the latest stash (including
    // `beforeServingApplication()` tweaks) is always applied and no state
    // leaks between requests. This must happen after the request body has been
    // buffered: nothing below suspends the fiber, so concurrent requests can't
    // swap the global application (e.g. facades) mid-request.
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

    foreach ($temporaryFiles as $temporaryFile) {
        @unlink($temporaryFile);
    }

    return new AmpResponse(status: $response->getStatusCode(), headers: $headers, body: $body);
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
