<?php

declare(strict_types=1);

namespace Notifier\Kafka;

use InvalidArgumentException;
use longlang\phpkafka\Consumer\ConsumeMessage;
use longlang\phpkafka\Consumer\Consumer;
use longlang\phpkafka\Consumer\ConsumerConfig;
use longlang\phpkafka\Producer\Producer;
use longlang\phpkafka\Producer\ProducerConfig;
use Notifier\Consumer\NotificationConsumer;
use Notifier\Consumer\OutcomeKind;
use Notifier\Retry\RetryPolicy;

/**
 * The consumer loop: poll, hand to the pipeline, act on the outcome.
 *
 * Manual offset management - autoCommit is off because the library
 * would commit even when processing failed, and losing notifications
 * is the one thing this service is not allowed to do.
 */
final class Worker
{
    private Consumer $consumer;

    private Producer $producer;

    private bool $stopRequested = false;

    public function __construct(
        private readonly NotificationConsumer $pipeline,
        private readonly RetryPolicy $retryPolicy,
        string $brokers,
        string $groupId,
        private readonly string $sourceTopic,
    ) {
        $config = new ConsumerConfig();
        $config->setBrokers($brokers);
        $config->setGroupId($groupId);
        $config->setTopic($this->topics());
        $config->setAutoCommit(false);

        $this->consumer = new Consumer($config);

        $producerConfig = new ProducerConfig();
        $producerConfig->setBrokers($brokers);
        $producerConfig->setAcks(-1);

        $this->producer = new Producer($producerConfig);
    }

    public function requestStop(): void
    {
        $this->stopRequested = true;
    }

    /**
     * @return list<string>
     */
    private function topics(): array
    {
        $topics = [$this->sourceTopic];

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $topics[] = $this->retryPolicy->retryTopicFor($attempt);
        }

        return $topics;
    }

    public function run(): void
    {
        while (! $this->stopRequested) {
            $message = $this->consumer->consume();

            if ($message === null) {
                usleep(100000);

                continue;
            }

            $this->consumer->ack($message);

            $this->process($message);
        }
    }

    private function process(ConsumeMessage $message): void
    {
        try {
            $parsed = NotificationMessage::decode((string) $message->getValue());
        } catch (InvalidArgumentException $e) {
            // garbage on the topic is never going to parse - dlq it raw
            $this->producer->send(
                $this->retryPolicy->deadLetterTopic(),
                (string) $message->getValue(),
                headers: ['x-error' => 'undecodable: '.$e->getMessage()],
            );

            return;
        }

        $notBefore = $this->notBefore($message);

        if ($notBefore !== null && $notBefore > time()) {
            // retry topics have no server-side delay, so the consumer
            // waits out the backoff itself - fine at this volume
            sleep(min($notBefore - time(), 30));

            if ($notBefore > time()) {
                $this->republish($message, $notBefore);

                return;
            }
        }

        $outcome = $this->pipeline->handle($parsed);

        switch ($outcome->kind) {
            case OutcomeKind::Delivered:
                break;

            case OutcomeKind::Duplicate:
                break;

            case OutcomeKind::Retry:
                $this->republishMessage($parsed, (string) $outcome->retryTopic, (int) $outcome->attempt);
                break;

            case OutcomeKind::DeadLetter:
                $this->producer->send(
                    $this->retryPolicy->deadLetterTopic(),
                    $parsed->encode(),
                    headers: ['x-error' => substr((string) $outcome->reason, 0, 200)],
                );
                break;
        }
    }

    private function republish(ConsumeMessage $message, int $notBefore): void
    {
        $headers = $this->headersAsMap($message);
        $headers['x-not-before'] = (string) $notBefore;

        $this->producer->send($message->getTopic(), (string) $message->getValue(), $message->getKey(), $headers);
    }

    /**
     * @return array<string, string>
     */
    private function headersAsMap(ConsumeMessage $message): array
    {
        $map = [];

        foreach ($message->getHeaders() as $header) {
            $map[$header->getHeaderKey()] = $header->getValue();
        }

        return $map;
    }

    private function republishMessage(NotificationMessage $message, string $topic, int $attempt): void
    {
        $delay = $this->retryPolicy->delayFor($attempt);

        $this->producer->send(
            $topic,
            $message->withAttempt($attempt)->encode(),
            $message->id,
            ['x-not-before' => (string) (time() + $delay)],
        );
    }

    private function notBefore(ConsumeMessage $message): ?int
    {
        $raw = $this->headersAsMap($message)['x-not-before'] ?? null;

        return $raw === null ? null : (int) $raw;
    }
}
