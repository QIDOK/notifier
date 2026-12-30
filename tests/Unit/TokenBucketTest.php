<?php

declare(strict_types=1);

namespace Notifier\Tests\Unit;

use Notifier\RateLimit\TokenBucket;
use PHPUnit\Framework\TestCase;

final class TokenBucketTest extends TestCase
{
    public function test_allows_up_to_capacity(): void
    {
        $bucket = new TokenBucket(capacity: 3.0, refillPerSecond: 1.0);

        $state = $bucket->attempt(3.0, 1000, 1000);
        self::assertTrue($state['allowed']);
        self::assertSame(2.0, $state['tokens']);
    }

    public function test_denies_when_empty(): void
    {
        $bucket = new TokenBucket(capacity: 3.0, refillPerSecond: 1.0);

        $state = $bucket->attempt(0.5, 1000, 1000);
        self::assertFalse($state['allowed']);
    }

    public function test_refills_over_time(): void
    {
        $bucket = new TokenBucket(capacity: 3.0, refillPerSecond: 1.0);

        // 2 seconds elapsed since the stored timestamp: +2 tokens
        $state = $bucket->attempt(0.0, 1000, 1002);
        self::assertTrue($state['allowed']);
    }

    public function test_refill_is_capped_at_capacity(): void
    {
        $bucket = new TokenBucket(capacity: 3.0, refillPerSecond: 1.0);

        $state = $bucket->attempt(3.0, 1000, 2000);
        // capped at 3, then one spent
        self::assertSame(2.0, $state['tokens']);
    }

    public function test_retry_after_estimates_wait(): void
    {
        $bucket = new TokenBucket(capacity: 3.0, refillPerSecond: 0.5);

        self::assertSame(0, $bucket->retryAfter(1.0));
        self::assertSame(2, $bucket->retryAfter(0.0));
    }
}
