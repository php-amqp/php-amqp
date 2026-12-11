<?php

namespace AMQP;

/**
 * Exchange types built into the broker, see Exchange::setType()
 */
enum ExchangeType: string
{
    case Direct = 'direct';
    case Fanout = 'fanout';
    case Topic = 'topic';
    case Headers = 'headers';
}
