<?php
/**
 * Ai Client
 *
 * @copyright 2026 Alexandra Tikhomirova
 * @license MIT
 */

namespace AlexTikhomirova\Ai\Exception;

use Throwable;

/**
 * Exception for errors where a request can be retried.
 *
 * Usually used for network errors, HTTP 429, and 5xx responses.
 * It may also carry the recommended delay before the next attempt.
 */
class RetryableRequestException extends \RuntimeException
{
    /**
     * Recommended delay before retrying, in milliseconds.
     *
     * If the value is {@code null}, the retry layer uses its own backoff strategy.
     */
    private ?int $sleepTimeMs;

    /**
     * @param string         $message     Error message.
     * @param int            $code        HTTP status or internal error code.
     * @param Throwable|null $previous    Previous exception.
     * @param int|null       $sleepTimeMs Recommended pause before retrying, in milliseconds.
     *
     * Example:
     * <code>
     * throw new RetryableRequestException('Too many requests', 429, null, 1500);
     * </code>
     */
    public function __construct(
        string $message = '',
        int $code = 0,
        ?Throwable $previous = null,
        ?int $sleepTimeMs = null
    ) {
        parent::__construct($message, $code, $previous);
        $this->sleepTimeMs = $sleepTimeMs;
    }

    /**
     * Returns the recommended pause before the next attempt.
     *
     * @return int|null Delay in milliseconds, or {@code null} when the default backoff should be used.
     *
     * Example:
     * <code>
     * $sleepMs = $exception->getSleepTimeMs();
     * </code>
     */
    public function getSleepTimeMs(): ?int
    {
        return $this->sleepTimeMs;
    }
}
