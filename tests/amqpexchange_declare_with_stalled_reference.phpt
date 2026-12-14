--TEST--
AMQPExchange - declare with stalled reference
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
amqp.deprecate_aliases=0
--FILE--
<?php
class ConnectionMock extends  AMQPConnection {
    public function __construct(array $credentials = array())
    {
    }
}

class ChannelMock extends AMQP\Channel {
    public function __construct(AMQPConnection $amqp_connection)
    {
    }
}

class ExchangeMock extends \AMQP\Exchange
{
    public function __construct(AMQP\Channel $amqp_channel)
    {
    }
}

$cnn = new ConnectionMock();
$ch = new ChannelMock($cnn);

$e = new ExchangeMock($ch);


try {
    $e->declareExchange();
} catch (\Exception $e) {
    echo get_class($e), "({$e->getCode()}): ", $e->getMessage(), PHP_EOL;
}

?>
--EXPECT--
AMQP\Exceptions\ChannelException(0): Could not declare exchange. Stale reference to the channel object.
