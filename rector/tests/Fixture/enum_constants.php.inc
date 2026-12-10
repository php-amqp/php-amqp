<?php

namespace App;

function migrate(\AMQPExchange $exchange, \AMQPConnection $connection): bool
{
    $exchange->setType(AMQP_EX_TYPE_DIRECT);
    $exchange->publish('body', null, AMQP_NOPARAM, ['delivery_mode' => AMQP_DELIVERY_MODE_PERSISTENT]);
    $connection->setSaslMethod(\AMQP_SASL_METHOD_EXTERNAL);

    return in_array($exchange->getType(), [AMQP_EX_TYPE_FANOUT, AMQP_EX_TYPE_TOPIC, AMQP_EX_TYPE_HEADERS], true)
        && AMQP_DELIVERY_MODE_TRANSIENT !== AMQP_SASL_METHOD_PLAIN;
}
-----
<?php

namespace App;

function migrate(\AMQP\Exchange $exchange, \AMQPConnection $connection): bool
{
    $exchange->setType(\AMQP\ExchangeType::Direct->value);
    $exchange->publish('body', null, \AMQP\PublishFlags::NOPARAM, ['delivery_mode' => \AMQP\DeliveryMode::Persistent->value]);
    $connection->setSaslMethod(\AMQP\SaslMethod::External->value);

    return in_array($exchange->getType(), [\AMQP\ExchangeType::Fanout->value, \AMQP\ExchangeType::Topic->value, \AMQP\ExchangeType::Headers->value], true)
        && \AMQP\DeliveryMode::Transient->value !== \AMQP\SaslMethod::Plain->value;
}
