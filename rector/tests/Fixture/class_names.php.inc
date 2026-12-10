<?php

namespace App;

use AMQPEnvelope;

final class Consumer
{
    public function __construct(private \AMQPQueue $queue)
    {
    }

    public function next(): ?AMQPEnvelope
    {
        try {
            $envelope = $this->queue->get();
        } catch (\AMQPQueueException $e) {
            return null;
        }

        return $envelope instanceof \AMQPEnvelope ? $envelope : null;
    }

    public static function create(\AMQPChannel $channel): self
    {
        return new self(new \AMQPQueue($channel));
    }
}
-----
<?php

namespace App;

final class Consumer
{
    public function __construct(private \AMQP\Queue $queue)
    {
    }

    public function next(): ?\AMQP\Envelope
    {
        try {
            $envelope = $this->queue->get();
        } catch (\AMQP\Exceptions\QueueException $e) {
            return null;
        }

        return $envelope instanceof \AMQP\Envelope ? $envelope : null;
    }

    public static function create(\AMQP\Channel $channel): self
    {
        return new self(new \AMQP\Queue($channel));
    }
}
