<?php

namespace AMQP\Flags;

/**
 * Flags accepted by {@link \AMQP\Queue::consume()}: AutoAck, NoLocal, JustConsume, NonBlocking
 */
interface ConsumeFlags extends Flag
{
}
