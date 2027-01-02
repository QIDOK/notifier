<?php

declare(strict_types=1);

namespace Notifier\Idempotency;

use Predis\ClientInterface;

/**
 * SET key 1 NX EX ttl - the whole implementation. Atomic by redis
 * semantics, so two consumers racing the same message after a
 * rebalance cannot both win.
 */
final readonly class RedisProcessedStore implements ProcessedStore
{
    public function __construct(
        private ClientInterface $redis,
        private string $prefix = 'processed:',
    ) {
    }

    public function claim(string $key, int $ttlSeconds): bool
    {
        $result = $this->redis->set(
            $this->prefix.$key,
            '1',
            'EX',
            $ttlSeconds,
            'NX',
        );

        return $result !== null;
    }
}
