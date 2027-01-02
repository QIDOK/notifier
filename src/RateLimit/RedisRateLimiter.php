<?php

declare(strict_types=1);

namespace Notifier\RateLimit;

use Predis\ClientInterface;

/**
 * Redis-backed token bucket. The math lives in TokenBucket, this is
 * just the persistence - read state, compute transition, write back.
 * Slight race between read and write is acceptable: worst case the
 * channel limit is exceeded by a trickle, not a flood.
 */
final readonly class RedisRateLimiter
{
    public function __construct(
        private ClientInterface $redis,
        private string $prefix = 'ratelimit:',
    ) {
    }

    public function isAllowed(string $key, TokenBucket $bucket): bool
    {
        $now = time();
        $stored = $this->redis->hgetall($this->prefix.$key);

        $tokens = isset($stored['tokens']) ? (float) $stored['tokens'] : $bucket->capacity;
        $timestamp = isset($stored['timestamp']) ? (int) $stored['timestamp'] : $now;

        $result = $bucket->attempt($tokens, $timestamp, $now);

        $this->redis->hset($this->prefix.$key, 'tokens', (string) $result['tokens'], 'timestamp', (string) $result['timestamp']);
        $this->redis->expire($this->prefix.$key, 3600);

        return $result['allowed'];
    }

    public function retryAfter(string $key, TokenBucket $bucket): int
    {
        $stored = $this->redis->hgetall($this->prefix.$key);
        $tokens = isset($stored['tokens']) ? (float) $stored['tokens'] : $bucket->capacity;

        return $bucket->retryAfter($tokens);
    }
}
