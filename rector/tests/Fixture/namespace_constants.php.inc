<?php

namespace App;

const AMQP_EX_TYPE_DIRECT = 'custom';
const AMQP_DURABLE = 99;

function migrate(\AMQPExchange $exchange): string
{
    // Constants of the namespace shadow the global ones and stay
    $exchange->setFlags(AMQP_DURABLE);
    $exchange->setFlags(\AMQP_AUTODELETE);
    $exchange->setType(\AMQP_EX_TYPE_TOPIC);

    return AMQP_EX_TYPE_DIRECT;
}
-----
<?php

namespace App;

const AMQP_EX_TYPE_DIRECT = 'custom';
const AMQP_DURABLE = 99;

function migrate(\AMQP\Exchange $exchange): string
{
    // Constants of the namespace shadow the global ones and stay
    $exchange->setFlags(AMQP_DURABLE);
    $exchange->setFlags(\AMQP\Flags\AutoDelete::Flag);
    $exchange->setType(\AMQP\ExchangeType::Topic->value);

    return AMQP_EX_TYPE_DIRECT;
}
