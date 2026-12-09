<?php

namespace AMQP;

/**
 * Whether the broker stores a message on disk, see BasicProperties::__construct() and Exchange::publish()
 */
enum DeliveryMode: int
{
    case Transient = 1;
    case Persistent = 2;
}
