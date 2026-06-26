<?php
/**
 * Ai Client Tests
 *
 * @copyright 2026 Alexandra Tikhomirova
 * @license MIT
 */
namespace AlexTikhomirova\Ai\Tests\Retry;
use AlexTikhomirova\Ai\Exception\RetryableRequestException;
use AlexTikhomirova\Ai\Retry\RetryHttpRequest;
use PHPUnit\Framework\TestCase;
/**
 * Tests for RetryHttpRequest.
 */
class RetryHttpRequestTest extends TestCase
{
    public function testRequestSucceedsOnFirstAttempt(): void
    {
        $retry = new RetryHttpRequest(3);
        $calls = 0;
        $result = $retry->request(function () use (&$calls) {
            $calls++;
            return 'ok';
        });
        $this->assertSame('ok', $result);
        $this->assertSame(1, $calls);
    }
    public function testRequestRetriesOnRetryableException(): void
    {
        $retry = new RetryHttpRequest(3, 0);
        $calls = 0;
        $result = $retry->request(function () use (&$calls) {
            $calls++;
            if ($calls < 3) {
                throw new RetryableRequestException('retry me', 500, null, 0);
            }
            return 'success after retries';
        });
        $this->assertSame('success after retries', $result);
        $this->assertSame(3, $calls);
    }
    public function testRequestThrowsAfterExhaustedRetries(): void
    {
        $retry = new RetryHttpRequest(3, 0);
        $this->expectException(RetryableRequestException::class);
        $retry->request(function () {
            throw new RetryableRequestException('always fails', 500, null, 0);
        });
    }
    public function testExhaustedRetriesPreservesOriginalException(): void
    {
        $retry = new RetryHttpRequest(2, 0);
        $thrown = null;
        try {
            $retry->request(function () {
                throw new RetryableRequestException('original', 503, null, 0);
            });
        } catch (RetryableRequestException $e) {
            $thrown = $e;
        }
        $this->assertNotNull($thrown);
        $this->assertSame('original', $thrown->getMessage());
    }
    public function testRequestDoesNotRetryOnNonRetryableCallbackResult(): void
    {
        $retry = new RetryHttpRequest(3, 0);
        $calls = 0;
        $result = $retry->request(function () use (&$calls) {
            $calls++;
            return 42;
        });
        // No error - only one call.
        $this->assertSame(42, $result);
        $this->assertSame(1, $calls);
    }
    public function testRequestPassesArgsToCallable(): void
    {
        $retry = new RetryHttpRequest(1, 0);
        $result = $retry->request(function (string $a, int $b) {
            return $a . $b;
        }, ['hello', 42]);
        $this->assertSame('hello42', $result);
    }
    public function testRequestCountMatchesAttempts(): void
    {
        $retry = new RetryHttpRequest(4, 0);
        $calls = 0;
        try {
            $retry->request(function () use (&$calls) {
                $calls++;
                throw new RetryableRequestException('fail', 500, null, 0);
            });
        } catch (RetryableRequestException $e) {
        }
        // 4 attempts: 1 initial call + 3 retries, then throw on the 4th attempt: attempts >= 4
        $this->assertSame(4, $calls);
    }
}
