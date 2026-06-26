<?php
/**
 * Ai Client
 *
 * @copyright 2026 Alexandra Tikhomirova
 * @license MIT
 */

namespace AlexTikhomirova\Ai\Retry;

use AlexTikhomirova\Ai\Exception\RetryableRequestException;

/**
 * Wrapper for retrying retryable HTTP requests.
 *
 * This class does not know anything about a specific OpenAI client: it simply
 * calls the given callable and retries it when {@see RetryableRequestException}
 * is thrown.
 */
final class RetryHttpRequest
{
    /**
     * Total number of attempts, including the first one.
     */
    protected int $attemptsTotal;

    /**
     * Base delay between attempts, in milliseconds.
     */
    protected int $baseSleepMs;

    /**
     * @param int $attempts    Number of request attempts.
     * @param int $baseSleepMs Base backoff delay, in milliseconds.
     *
     * Example:
     * <code>
     * $retry = new RetryHttpRequest(3, 500);
     * </code>
     */
    public function __construct(int $attempts = 3, int $baseSleepMs = 500)
    {
        $this->attemptsTotal = $attempts;
        $this->baseSleepMs = $baseSleepMs;
    }

    /**
     * Executes a callable and retries it on retryable errors.
     *
     * If the exception contains a recommended delay, that delay is used.
     * Otherwise, a simple exponential backoff is applied.
     *
     * @param callable $function Function or method to call.
     * @param array    $args     Arguments passed to the callable.
     *
     * @return mixed
     *
     * @throws RetryableRequestException If all attempts are exhausted.
     *
     * Example:
     * <code>
     * $retry = new RetryHttpRequest();
     * $result = $retry->request([$transport, 'sendRequest'], ['POST', '/v1/responses', $payload]);
     * </code>
     */
    public function request(callable $function, array $args = [])
    {
        $attempt = 0;

        while (true) {
            try {
                return call_user_func_array($function, $args);
            } catch (RetryableRequestException $againRequest) {
                $attempt++;
                if ($attempt >= $this->attemptsTotal) {
                    throw $againRequest;
                }

                // Use the server-provided delay, or fall back to local backoff.
                $sleepMs = $againRequest->getSleepTimeMs();
                if ($sleepMs === null) {
                    $sleepMs = $this->baseSleepMs * (1 << ($attempt - 1));
                }

                if ($sleepMs > 0) {
                    usleep($sleepMs * 1000);
                }
            }
        }
    }
}
