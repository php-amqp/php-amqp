--TEST--
AMQPConnectionIO::getStream() refuses writes through curl's file options
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
elseif (!extension_loaded("curl")) print "skip curl extension is not loaded";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$ch = new AMQP\Channel($cnn);
$q = new AMQP\Queue($ch);
$q->setFlags(AMQP\Flags\Exclusive::Flag);
$q->declareQueue();

// curl gets a FILE* wrapping the stream, so its writes still go through the stream's guarded write
$curl = curl_init('file://' . __FILE__);
curl_setopt($curl, CURLOPT_FILE, $cnn->io()->getStream());
curl_exec($curl);
unset($curl);

// Nothing was injected into the connection
(new AMQP\Exchange($ch))->publish('intact', $q->getName());
$q->consume(function (AMQP\Envelope $envelope) {
    echo "received: ", $envelope->getBody(), "\n";
    return false;
});
?>
==DONE==
--EXPECTF--
%AWarning: %s(): Writing to the AMQP connection stream is not allowed in %s on line %d
%Areceived: intact
==DONE==
