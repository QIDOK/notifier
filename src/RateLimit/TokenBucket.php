<?php

declare(strict_types=1);

namespace Notifier\RateLimit;

/**
 * Token bucket math, pure and clock-injected. Channels like telegram
 * bot api have hard rate limits and answering them with retries
 * makes everything worse - better to not hit them at all.
 *
 * The state (tokens + timestamp) lives outside this class, in redis.
 * This class only computes transitions, which keeps it trivially
 * testable and free of io.
 */
final readonly class TokenBucket
{
    public function __construct(
        public float $capacity,
        public float $refillPerSecond,
    ) {
    }

    /**
     * Given stored state and current time, decide whether a token can
     * be spent and what the new state would be.
     *
     * @return array{allowed: bool, tokens: float, timestamp: int}
     */
    public function attempt(float $tokens, int $timestamp, int $now): array
    {
        $elapsed = max(0, $now - $timestamp);
        $available = min($this->capacity, $tokens + $elapsed * $this->refillPerSecond);

        if ($available < 1.0) {
            return [
                'allowed' => false,
                'tokens' => $available,
                'timestamp' => $now,
            ];
        }

        return [
            'allowed' => true,
            'tokens' => $available - 1.0,
            'timestamp' => $now,
        ];
    }

    /**
     * Seconds until at least one token is available again.
     */
    public function retryAfter(float $tokens): int
    {
        if ($tokens >= 1.0) {
            return 0;
        }

        return (int) ceil((1.0 - $tokens) / $this->refillPerSecond);
    }
}
