<?php

function migrate(): array
{
    return [
        AMQP_JUST_CONSUME | AMQP_NB_CONSUME | AMQP_NOLOCAL | AMQP_AUTOACK,
        AMQP_EXCLUSIVE,
        AMQP_INTERNAL,
        AMQP_IFEMPTY | AMQP_IFUNUSED,
        AMQP_MANDATORY | AMQP_IMMEDIATE,
        AMQP_MULTIPLE | AMQP_REQUEUE,
    ];
}
-----
<?php

function migrate(): array
{
    return [
        \AMQP\ConsumeFlags::JUST_CONSUME | \AMQP\ConsumeFlags::NB_CONSUME | \AMQP\ConsumeFlags::NOLOCAL | \AMQP\ConsumeFlags::AUTOACK,
        \AMQP\QueueFlags::EXCLUSIVE,
        \AMQP\ExchangeFlags::INTERNAL,
        \AMQP\DeleteFlags::IFEMPTY | \AMQP\DeleteFlags::IFUNUSED,
        \AMQP\PublishFlags::MANDATORY | \AMQP\PublishFlags::IMMEDIATE,
        \AMQP\AckFlags::MULTIPLE | \AMQP\AckFlags::REQUEUE,
    ];
}
