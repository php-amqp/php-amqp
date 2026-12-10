<?php

function migrate($unknown): int
{
    $unknown->setFlags(AMQP_DURABLE);

    return AMQP_PASSIVE | AMQP_NOPARAM;
}
