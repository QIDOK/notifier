<?php

declare(strict_types=1);

namespace Notifier\Tests\Unit;

use Notifier\Retry\RetryPolicy;
use PHPUnit\Framework\TestCase;

final class RetryPolicyTest extends TestCase
{
    public function test_transient_failures_retry_until_attempts_run_out(): void
    {
        $policy = new RetryPolicy([60, 600, 3600]);

        self::assertTrue($policy->shouldRetry(1, transient: true));
        self::assertTrue($policy->shouldRetry(2, transient: true));
        self::assertTrue($policy->shouldRetry(3, transient: true));
        self::assertFalse($policy->shouldRetry(4, transient: true));
    }

    public function test_permanent_failures_never_retry(): void
    {
        $policy = new RetryPolicy();

        self::assertFalse($policy->shouldRetry(1, transient: false));
    }

    public function test_delays_grow_exponentially(): void
    {
        $policy = new RetryPolicy();

        self::assertSame(60, $policy->delayFor(1));
        self::assertSame(600, $policy->delayFor(2));
        self::assertSame(3600, $policy->delayFor(3));
    }

    public function test_retry_topics_mirror_delays(): void
    {
        $policy = new RetryPolicy();

        self::assertSame('notifications.retry.1m', $policy->retryTopicFor(1));
        self::assertSame('notifications.retry.10m', $policy->retryTopicFor(2));
        self::assertSame('notifications.retry.1h', $policy->retryTopicFor(3));
    }
}
