<?php
/**
 * Ai Client Tests
 *
 * @copyright 2026 Alexandra Tikhomirova
 * @license MIT
 */

namespace AlexTikhomirova\Ai\Tests\Transport;

use AlexTikhomirova\Ai\Exception\AiRequestException;
use AlexTikhomirova\Ai\Exception\RetryableRequestException;
use AlexTikhomirova\Ai\Transport\GuzzleTransport;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * Tests for GuzzleTransport.
 *
 * The transport creates the Guzzle client internally,
 * so HTTP scenarios use a small local server.
 */
class GuzzleTransportTest extends TestCase
{
    /** @var resource|null */
    private static $serverProcess;

    private static string $serverHost = '127.0.0.1';

    private static int $serverPort;

    private static string $routerFile;

    public static function setUpBeforeClass(): void
    {
        self::$serverPort = self::findFreePort();
        self::$routerFile = self::createRouterFile();
        self::$serverProcess = self::startServer(self::$serverPort, self::$routerFile);
        self::waitForServer(self::$serverHost, self::$serverPort);
    }

    public static function tearDownAfterClass(): void
    {
        if (is_resource(self::$serverProcess)) {
            proc_terminate(self::$serverProcess);
            proc_close(self::$serverProcess);
        }

        if (isset(self::$routerFile) && is_file(self::$routerFile)) {
            @unlink(self::$routerFile);
        }
    }

    public function testRequestReturnsDecodedArrayForSuccessfulResponse(): void
    {
        $transport = $this->createTransport();
        $payload = ['model' => 'gpt-4o-mini', 'input' => 'Привет'];

        $response = $transport->request('POST', '/success', $payload);

        $this->assertTrue($response['ok']);
        $this->assertSame('POST', $response['method']);
        $this->assertSame('/success', $response['path']);
        $this->assertSame('Bearer test-key', $response['authorization']);
        $this->assertSame('application/json', $response['content_type']);
        $this->assertSame($payload, $response['body']);
    }

    public function testRequestThrowsForUnsupportedMethod(): void
    {
        $transport = $this->createTransport();

        $this->expectException(AiRequestException::class);
        $this->expectExceptionMessage('Only POST is supported by this transport at the moment.');

        $transport->request('GET', '/success');
    }

    public function testSendRequestThrowsOnInvalidJson(): void
    {
        $transport = $this->createTransport();

        $this->expectException(AiRequestException::class);
        $this->expectExceptionMessage('Invalid JSON received from OpenAI API.');

        $this->invokeSendRequest($transport, 'POST', '/invalid-json', []);
    }

    public function testSendRequestThrowsAiRequestExceptionForBadRequest(): void
    {
        $transport = $this->createTransport();

        try {
            $this->invokeSendRequest($transport, 'POST', '/bad-request', []);
            $this->fail('AiRequestException was not thrown.');
        } catch (AiRequestException $e) {
            $this->assertSame(400, $e->getCode());
            $this->assertSame('Bad request from test server', $e->getMessage());
        }
    }

    public function testSendRequestThrowsRetryableExceptionForRateLimitWithSleepTime(): void
    {
        $transport = $this->createTransport();

        try {
            $this->invokeSendRequest($transport, 'POST', '/rate-limit', []);
            $this->fail('RetryableRequestException was not thrown.');
        } catch (RetryableRequestException $e) {
            $this->assertSame(429, $e->getCode());
            $this->assertSame('Rate limit from test server', $e->getMessage());
            $this->assertSame(2000, $e->getSleepTimeMs());
        }
    }

    public function testSendRequestThrowsRetryableExceptionForServerError(): void
    {
        $transport = $this->createTransport();

        try {
            $this->invokeSendRequest($transport, 'POST', '/server-error', []);
            $this->fail('RetryableRequestException was not thrown.');
        } catch (RetryableRequestException $e) {
            $this->assertSame(500, $e->getCode());
            $this->assertSame('Server error from test server', $e->getMessage());
            $this->assertNull($e->getSleepTimeMs());
        }
    }

    public function testSendRequestThrowsRetryableExceptionForNetworkError(): void
    {
        $transport = new GuzzleTransport('test-key', 'http://127.0.0.1:1', 0.1);

        try {
            $this->invokeSendRequest($transport, 'POST', '/unreachable', []);
            $this->fail('RetryableRequestException was not thrown.');
        } catch (RetryableRequestException $e) {
            $this->assertSame('Network error while calling OpenAI API.', $e->getMessage());
        }
    }

    public function testExtractRetryDelayMsConvertsSecondsToMilliseconds(): void
    {
        $transport = $this->createTransport();
        $method = new ReflectionMethod(GuzzleTransport::class, 'extractRetryDelayMs');
        $method->setAccessible(true);

        $this->assertSame(3000, $method->invoke($transport, '3'));
    }

    public function testExtractRetryDelayMsConvertsHttpDateToMilliseconds(): void
    {
        $transport = $this->createTransport();
        $method = new ReflectionMethod(GuzzleTransport::class, 'extractRetryDelayMs');
        $method->setAccessible(true);
        $retryAfter = gmdate('D, d M Y H:i:s', time() + 2) . ' GMT';

        $sleepTimeMs = $method->invoke($transport, $retryAfter);

        $this->assertIsInt($sleepTimeMs);
        $this->assertGreaterThanOrEqual(0, $sleepTimeMs);
        $this->assertLessThanOrEqual(3000, $sleepTimeMs);
    }

    private function createTransport(): GuzzleTransport
    {
        return new GuzzleTransport(
            'test-key',
            sprintf('http://%s:%d', self::$serverHost, self::$serverPort),
            1.0
        );
    }

    private function invokeSendRequest(GuzzleTransport $transport, string $method, string $path, array $payload): array
    {
        $reflectionMethod = new ReflectionMethod(GuzzleTransport::class, 'sendRequest');
        $reflectionMethod->setAccessible(true);

        return $reflectionMethod->invoke($transport, $method, $path, $payload);
    }

    private static function findFreePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        if ($socket === false) {
            throw new \RuntimeException('Cannot allocate free TCP port for test server: ' . $errstr);
        }

        $address = stream_socket_get_name($socket, false);
        fclose($socket);

        if ($address === false) {
            throw new \RuntimeException('Cannot determine allocated TCP port for test server.');
        }

        return (int) substr(strrchr($address, ':'), 1);
    }

    private static function createRouterFile(): string
    {
        $file = __DIR__ . '/_guzzle_transport_test_router.php';

        $routerCode = <<<'PHP'
<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$body = file_get_contents('php://input');
$decodedBody = json_decode($body, true);
$authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';

header('Content-Type: application/json');

switch ($path) {
    case '/success':
        echo json_encode([
            'ok' => true,
            'method' => $_SERVER['REQUEST_METHOD'],
            'path' => $path,
            'authorization' => $authorization,
            'content_type' => $contentType,
            'body' => $decodedBody,
        ]);
        break;

    case '/invalid-json':
        header('Content-Type: text/plain');
        echo 'not a json response';
        break;

    case '/bad-request':
        http_response_code(400);
        echo json_encode([
            'error' => ['message' => 'Bad request from test server'],
        ]);
        break;

    case '/rate-limit':
        http_response_code(429);
        header('Retry-After: 2');
        echo json_encode([
            'error' => ['message' => 'Rate limit from test server'],
        ]);
        break;

    case '/server-error':
        http_response_code(500);
        echo json_encode([
            'error' => ['message' => 'Server error from test server'],
        ]);
        break;

    default:
        http_response_code(404);
        echo json_encode([
            'error' => ['message' => 'Unknown test endpoint'],
        ]);
}
PHP;

        file_put_contents($file, $routerCode);

        return $file;
    }

    /**
     * @return resource
     */
    private static function startServer(int $port, string $routerFile)
    {
        $command = sprintf(
            'php -S %s:%d -t %s %s',
            self::$serverHost,
            $port,
            escapeshellarg(dirname($routerFile)),
            escapeshellarg($routerFile)
        );

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['file', sys_get_temp_dir() . '/ai-client-server-out.log', 'a'],
            2 => ['file', sys_get_temp_dir() . '/ai-client-server-err.log', 'a'],
        ];

        $process = proc_open($command, $descriptors, $pipes);
        if (!is_resource($process)) {
            throw new \RuntimeException('Cannot start local HTTP server for transport tests.');
        }

        if (isset($pipes[0]) && is_resource($pipes[0])) {
            fclose($pipes[0]);
        }

        return $process;
    }

    private static function waitForServer(string $host, int $port): void
    {
        $started = false;

        for ($i = 0; $i < 50; $i++) {
            $connection = @fsockopen($host, $port, $errno, $errstr, 0.1);
            if (is_resource($connection)) {
                fclose($connection);
                $started = true;
                break;
            }

            usleep(100000);
        }

        if (!$started) {
            throw new \RuntimeException('Local HTTP server for transport tests did not start in time.');
        }
    }
}

