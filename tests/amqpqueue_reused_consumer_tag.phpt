--TEST--
Buffered deliveries stay with the original subscription when a consumer tag is reused
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
$c = (new AMQP\ConnectionPool())->connect(AMQP\ConnectionInfo::create(['host' => getenv('PHP_AMQP_HOST'), 'readTimeout' => 3]));
$ch = new AMQP\Channel($c);
$q = new AMQP\Queue($ch);
$q->setFlags(AMQP\Flags\Exclusive::Flag);
$q->declareQueue();
$x = new AMQP\Exchange($ch);
$b = new AMQP\Queue($ch);
$b->setFlags(AMQP\Flags\Exclusive::Flag);
$b->declareQueue();
$ch->qos(0, 2);
$x->publish('A1', $q->getName());
$x->publish('A2', $q->getName());
$q->consume(function ($e, $queue) {
    $queue->ack($e->getDeliveryTag());
    return false;
}, AMQP\Flags\None::Flag, 'shared');
$q->cancel();
$x->publish('B1', $b->getName());
$b->consume(function ($e, $queue) use ($b) {
    var_dump($queue === $b);
    echo $e->getConsumerTag(), ' ', $e->getBody(), PHP_EOL;
    $queue->ack($e->getDeliveryTag());
    return false;
}, AMQP\Flags\None::Flag, 'shared');
$b->cancel('shared');
var_dump(count($ch->getConsumers()));
$old = $q->get(AMQP\Flags\AutoAck::Flag);
echo $old ? $old->getBody() : 'missing', PHP_EOL;
?>
--EXPECT--
bool(true)
shared B1
int(0)
A2
