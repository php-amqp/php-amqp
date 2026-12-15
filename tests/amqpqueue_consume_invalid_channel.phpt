--TEST--
AMQPQueue::consume() rejects deliveries on channels outside the negotiated range
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
// Channel 0 always reaches the extension's check, librabbitmq >= 0.18 already rejects ids above channel-max itself
foreach ([0, 500] as $deliverChannel) {
    $broker = proc_open(
        [PHP_BINARY, '-n', __DIR__ . '/_fake_broker.php.inc', (string) $deliverChannel],
        [1 => ['pipe', 'w']],
        $pipes
    );
    $port = (int) fgets($pipes[1]);

    $cnn = new AMQPConnection(['host' => '127.0.0.1', 'port' => $port, 'read_timeout' => 5, 'write_timeout' => 5]);
    $cnn->connect();
    $ch = new AMQP\Channel($cnn);
    $q = new AMQP\Queue($ch);
    $q->setName('test');

    try {
        $q->consume(function () {
            echo "Callback must not be called", PHP_EOL;
            return false;
        });
    } catch (AMQP\Exceptions\Exception $e) {
        echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
    }

    var_dump($cnn->isConnected());

    fclose($pipes[1]);
    proc_close($broker);
}
?>
==DONE==
--EXPECTREGEX--
AMQP\\Exceptions\\QueueException: Received delivery on invalid channel 0
bool\(false\)
(AMQP\\Exceptions\\QueueException: Received delivery on invalid channel 500|AMQP\\Exceptions\\Exception: invalid AMQP data)
bool\(false\)
==DONE==
