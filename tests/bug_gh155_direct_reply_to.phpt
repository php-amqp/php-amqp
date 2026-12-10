--TEST--
#155 RabbitMQ's Direct reply-to (related to consume multiple)
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

$channel  = new AMQP\Channel($cnn);
$exchange = new AMQP\Exchange($channel);


$q_reply_to = new AMQP\Queue($channel);
$q_reply_to->setName('amq.rabbitmq.reply-to');
$q_reply_to->consume(null, AMQP\ConsumeFlags::AUTOACK);


// this will be kind out long-living queue to
$q_request = new AMQP\Queue($channel);
$q_request->setName('reply-to-requests');
$q_request->setFlags(AMQP\QueueFlags::DURABLE);
$q_request->declareQueue();
$q_request->purge();

$q_request_name = $q_request->getName();

echo 'Publishing request...' . PHP_EOL;

$exchange->publish('request', $q_request_name, AMQP\PublishFlags::NOPARAM, array('reply_to' => 'amq.rabbitmq.reply-to'));

$request_message = $q_request->get(AMQP\ConsumeFlags::AUTOACK);

$reply_to = $request_message->getReplyTo();

echo 'Reply-to queue: ', $reply_to, PHP_EOL;

echo 'Prepare response queue...' . PHP_EOL;

$channel_2 = new AMQP\Channel($cnn);

$q_reply = new AMQP\Queue($channel_2);
$q_reply->setName($reply_to);
$q_reply->setFlags(AMQP\QueueFlags::PASSIVE);
$q_reply->declareQueue();

echo 'Publishing response...' . PHP_EOL;

$exchange->publish('response', $reply_to);


echo 'Waiting for reply...' . PHP_EOL;
$q_reply_to->consume(function (AMQP\Envelope $message, AMQP\Queue $queue) {
    echo $message->getBody() . ': ' . $message->getRoutingKey() . PHP_EOL;

    echo 'Received on ', $queue->getName(), ' queue', PHP_EOL;

    return false;
}, AMQP\ConsumeFlags::JUST_CONSUME);

echo 'done', PHP_EOL;



?>
--EXPECTF--
Publishing request...
Reply-to queue: amq.rabbitmq.reply-to.%s.%s==
Prepare response queue...
Publishing response...
Waiting for reply...
response: amq.rabbitmq.reply-to.%s.%s==
Received on amq.rabbitmq.reply-to queue
done