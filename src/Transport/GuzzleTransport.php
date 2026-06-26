<?php
/**
 * Ai Client
 *
 * @copyright 2026 Alexandra Tikhomirova
 * @license MIT
 */

namespace AlexTikhomirova\Ai\Transport;

use AlexTikhomirova\Ai\Exception\AiRequestException;
use AlexTikhomirova\Ai\Exception\RetryableRequestException;
use AlexTikhomirova\Ai\Retry\RetryHttpRequest;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use Throwable;

/**
 * Guzzle-based transport for the OpenAI API.
 *
 * This class is responsible only for the HTTP layer: building headers,
 * sending requests, handling retryable errors, decoding JSON, and converting
 * HTTP statuses into exceptions.
 */
class GuzzleTransport implements TransportInterface
{
    /**
     * OpenAI API key.
     */
    private string $apiKey;

    /**
     * API base URL.
     */
    private string $baseUri;

    /**
     * HTTP request timeout in seconds.
     */
    private float $timeout;

    /**
     * @param string $apiKey  OpenAI API key.
     * @param string $baseUri API base URL.
     * @param float  $timeout Request timeout in seconds.
     *
     * Example:
     * <code>
     * $transport = new \AlexTikhomirova\Ai\Transport\GuzzleTransport(
     *     'sk-...',
     *     'https://api.openai.com',
     *     30.0
     * );
     * </code>
     */
    public function __construct(
        string $apiKey,
        string $baseUri = 'https://api.openai.com',
        float $timeout = 30.0
    ) {
        $this->apiKey = $apiKey;
        $this->baseUri = rtrim($baseUri, '/');
        $this->timeout = $timeout;
    }

    /**
     * Sends an HTTP request with retryable error support.
     *
     * This public method wraps the low-level {@see self::sendRequest()} call:
     * it adds retry logic and normalizes unexpected transport errors.
     *
     * @param string $method  HTTP method. Currently only {@code POST} is supported.
     * @param string $path    Relative API path, for example {@code /v1/responses}.
     * @param array  $payload Request JSON payload.
     *
     * @return array Raw decoded OpenAI API response.
     *
     * @throws AiRequestException
     * @throws RetryableRequestException
     *
     * Example:
     * <code>
     * $data = $transport->request('POST', '/v1/responses', [
     *     'model' => 'gpt-4o-mini',
     *     'input' => 'Return a short answer.'
     * ]);
     * </code>
     */
    public function request(string $method, string $path, array $payload = []): array
    {
        try {
            // Public layer: run the low-level request through the retry wrapper.
            return (new RetryHttpRequest())->request(
                function (string $requestMethod, string $requestPath, array $requestPayload = []): array {
                    return $this->sendRequest($requestMethod, $requestPath, $requestPayload);
                },
                [$method, $path, $payload]
            );
        } catch (RetryableRequestException|AiRequestException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new AiRequestException('Unexpected transport error while calling OpenAI API.', 0, $e);
        }
    }

    /**
     * Sends a single HTTP request without retry logic.
     *
     * @param string $method  HTTP method.
     * @param string $path    Relative API path.
     * @param array  $payload JSON payload.
     *
     * @return array
     *
     * @throws AiRequestException
     * @throws RetryableRequestException
     */
    private function sendRequest(string $method, string $path, array $payload = []): array
    {
        $method = strtoupper($method);
        if ($method !== 'POST') {
            throw new AiRequestException('Only POST is supported by this transport at the moment.');
        }

        $uri = $this->baseUri . '/' . ltrim($path, '/');
        $options = [
            'headers' => $this->buildHeaders(),
            'timeout' => $this->timeout,
            'http_errors' => false,
            'json' => $payload,
        ];
        $client = new Client();
        try {
            $response = $client->request('POST', $uri, $options);
        } catch (ConnectException $e) {
            throw new RetryableRequestException('Network error while calling OpenAI API.', 0, $e);
        } catch (Throwable $e) {
            throw new AiRequestException('Unexpected transport error while calling OpenAI API.', 0, $e);
        }

        $statusCode = $response->getStatusCode();
        $body = (string) $response->getBody();
        $decoded = $this->decodeJson($body);

        if ($statusCode >= 200 && $statusCode < 300) {
            return $decoded;
        }

        $message = $this->extractErrorMessage($decoded, $body, $statusCode);
        if ($statusCode === 429 || $statusCode >= 500) {
            // A recommended delay may be provided in the Retry-After header.
            $sleepTimeMs = $this->extractRetryDelayMs($response->getHeaderLine('Retry-After'));
            throw new RetryableRequestException($message, $statusCode, null, $sleepTimeMs);
        }

        throw new AiRequestException($message, $statusCode);
    }

    /**
     * Builds HTTP request headers for the OpenAI API.
     *
     * @return array
     */
    private function buildHeaders(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
    }

    /**
     * Decodes a JSON string into an array.
     *
     * @param string $body Response body.
     *
     * @return array
     *
     * @throws AiRequestException If the body is not valid JSON.
     */
    private function decodeJson(string $body): array
    {
        if ($body === '') {
            return [];
        }

        $decoded = json_decode($body, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            throw new AiRequestException('Invalid JSON received from OpenAI API.');
        }

        return $decoded;
    }

    /**
     * Builds a human-readable error message from an API response.
     *
     * @param array  $decoded    Decoded response JSON.
     * @param string $body       Original response body.
     * @param int    $statusCode Response HTTP status.
     *
     * @return string
     */
    private function extractErrorMessage(array $decoded, string $body, int $statusCode): string
    {
        if (isset($decoded['error']['message']) && is_string($decoded['error']['message'])) {
            return $decoded['error']['message'];
        }

        if ($body !== '') {
            return sprintf('OpenAI API error (HTTP %d): %s', $statusCode, $body);
        }

        return sprintf('OpenAI API error (HTTP %d).', $statusCode);
    }

    /**
     * Converts a {@code Retry-After} header value to milliseconds.
     *
     * Two formats are supported: seconds and HTTP-date.
     *
     * @param string $retryAfter {@code Retry-After} header value.
     *
     * @return int|null
     */
    private function extractRetryDelayMs(string $retryAfter): ?int
    {
        if ($retryAfter === '') {
            return null;
        }

        // Retry-After may be provided as a number of seconds.
        if (ctype_digit($retryAfter)) {
            return (int) $retryAfter * 1000;
        }

        // Retry-After may also be provided as an HTTP-date.
        $retryAt = strtotime($retryAfter);
        if ($retryAt === false) {
            return null;
        }

        $seconds = $retryAt - time();
        if ($seconds <= 0) {
            return 0;
        }

        return $seconds * 1000;
    }
}
