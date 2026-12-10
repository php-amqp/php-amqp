<?php

namespace AMQP\Flags;

/**
 * Flags accepted by {@link \AMQP\Queue::setFlags()}: Durable, Passive, AutoDelete, Exclusive
 */
interface QueueFlags extends Flag
{
}
