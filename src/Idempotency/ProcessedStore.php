<?php

declare(strict_types=1);

namespace Notifier\Idempotency;

/**
 * Kafka gives at-least-once delivery, so duplicates are not an edge
 * case, they are the normal case after every rebalance or restart.
 * The store answers one question: have we already processed this
 * message? Keys expire - notifications stop being retryable long
 * before the ttl ends, so a few days of memory is plenty.
 */
interface ProcessedStore
{
    /**
     * Mark the key as processed. Returns false if it already was -
     * meaning this delivery is a duplicate and must be skipped.
     */
    public function claim(string $key, int $ttlSeconds): bool;
}
