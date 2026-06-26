<?php
/**
 * Ai Client Tests
 *
 * @copyright 2026 Alexandra Tikhomirova
 * @license MIT
 */
namespace AlexTikhomirova\Ai\Tests\Exception;
use AlexTikhomirova\Ai\Exception\RetryableRequestException;
use PHPUnit\Framework\TestCase;
/**
 * Tests for RetryableRequestException.
 */
class RetryableRequestExceptionTest extends TestCase
{
    public function testGetSleepTimeMsReturnsProvidedValue(): void
    {
        $e = new RetryableRequestException('err', 429, null, 1500);
        $this->assertSame(1500, $e->getSleepTimeMs());
    }
    public function testGetSleepTimeMsReturnsNullByDefault(): void
    {
        $e = new RetryableRequestException('err');
        $this->assertNull($e->getSleepTimeMs());
    }
    public function testGetSleepTimeMsReturnsZero(): void
    {
        $e = new RetryableRequestException('err', 0, null, 0);
        $this->assertSame(0, $e->getSleepTimeMs());
    }
    public function testMessageAndCodeArePreserved(): void
    {
        $e = new RetryableRequestException('rate limited', 429);
        $this->assertSame('rate limited', $e->getMessage());
        $this->assertSame(429, $e->getCode());
    }
    public function testPreviousExceptionIsPreserved(): void
    {
        $prev = new \RuntimeException('cause');
        $e = new RetryableRequestException('wrapped', 0, $prev);
        $this->assertSame($prev, $e->getPrevious());
    }
}
