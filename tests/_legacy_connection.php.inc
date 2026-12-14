<?php
// Tests that still construct AMQPConnection should see all other deprecations, including timeout notices.
function ignoreLegacyConnectionNotice(int $level, string $message): bool
{
    return $message === 'Class AMQPConnection is deprecated, use AMQP\ConnectionInfo and AMQP\ConnectionPool instead';
}

set_error_handler('ignoreLegacyConnectionNotice', E_DEPRECATED);
