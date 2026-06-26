<?php
/**
 * Ai Client
 *
 * @copyright 2026 Alexandra Tikhomirova
 * @license MIT
 */

namespace AlexTikhomirova\Ai\Transport;

/**
 * Transport-layer contract for sending AI API requests.
 */
interface TransportInterface
{
    /**
     * Sends a request to the AI API and returns the raw decoded response.
     *
     * @param string $method  HTTP request method.
     * @param string $path    Relative API path, for example {@code /v1/responses}.
     * @param array  $payload Request JSON payload.
     *
     * @return array Raw decoded API response.
     *
     * Example:
     * <code>
     * $data = $transport->request('POST', '/v1/responses', [
     *     'model' => 'gpt-4o-mini',
     *     'input' => 'Hello'
     * ]);
     * </code>
     */
    public function request(string $method, string $path, array $payload = []): array;
}
