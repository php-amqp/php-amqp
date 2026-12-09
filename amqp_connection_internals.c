/*
  +----------------------------------------------------------------------+
  | PHP Version 5                                                        |
  +----------------------------------------------------------------------+
  | Copyright (c) 1997-2007 The PHP Group                                |
  +----------------------------------------------------------------------+
  | This source file is subject to version 3.01 of the PHP license,      |
  | that is bundled with this package in the file LICENSE, and is        |
  | available through the world-wide-web at the following url:           |
  | http://www.php.net/license/3_01.txt                                  |
  | If you did not receive a copy of the PHP license and are unable to   |
  | obtain it through the world-wide-web, please send a note to          |
  | license@php.net so we can mail you a copy immediately.               |
  +----------------------------------------------------------------------+
  | Author: Alexandre Kalendarev akalend@mail.ru Copyright (c) 2009-2010 |
  | Lead:                                                                |
  | - Pieter de Zwart                                                    |
  | Maintainers:                                                         |
  | - Brad Rodriguez                                                     |
  | - Jonathan Tansavatdi                                                |
  +----------------------------------------------------------------------+
*/
#ifdef HAVE_CONFIG_H
    #include "config.h"
#endif

#include "php.h"
#include "zend_exceptions.h"
#include "zend_interfaces.h"
#include "php_network.h"

#ifdef PHP_WIN32
    #if PHP_VERSION_ID >= 80000
        #include <stdint.h>
    #else
        #include "win32/php_stdint.h"
    #endif
    #include "win32/signal.h"
#else
    #include <signal.h>
    #include <stdint.h>
#endif
#if HAVE_LIBRABBITMQ_NEW_LAYOUT
    #include <rabbitmq-c/amqp.h>
    #include <rabbitmq-c/framing.h>
#else
    #include <amqp.h>
    #include <amqp_framing.h>
#endif

#include "php_amqp.h"
#include "amqp_connection.h"
#include "amqp_connection_internals.h"

zend_class_entry *amqp_connection_internals_class_entry;
#define this_ce amqp_connection_internals_class_entry

/* {{{ proto AMQPConnectionInternals::__construct()
Only AMQPConnection::expose() creates instances */
static PHP_METHOD(amqp_connection_internals_class, __construct) { PHP_AMQP_NOPARAMS() }
/* }}} */

/* Socket stream ops that leave the descriptor open on close, as librabbitmq owns it */
static php_stream_ops php_amqp_socket_stream_ops;

static int php_amqp_socket_stream_close(php_stream *stream, int close_handle)
{
    pefree(stream->abstract, stream->is_persistent);
    return 0;
}

/* {{{ proto resource|null AMQPConnectionInternals::getSocket() */
static PHP_METHOD(amqp_connection_internals_class, getSocket)
{
    zval rv;
    amqp_connection_object *connection;
    amqp_socket_t *socket;
    php_stream *stream;

    PHP_AMQP_NOPARAMS()

    connection = PHP_AMQP_GET_CONNECTION(PHP_AMQP_READ_THIS_PROP("connection"));

    if (connection->connection_resource == NULL || !connection->connection_resource->is_connected) {
        RETURN_NULL();
    }

    socket = amqp_get_socket(connection->connection_resource->connection_state);
    if (socket == NULL || amqp_socket_get_sockfd(socket) < 0) {
        RETURN_NULL();
    }

    stream = php_stream_sock_open_from_socket((php_socket_t) amqp_socket_get_sockfd(socket), NULL);
    if (stream == NULL) {
        RETURN_NULL();
    }

    /* php_stream_generic_socket_ops is not exported, so derive ours from the stream */
    if (php_amqp_socket_stream_ops.close != php_amqp_socket_stream_close) {
        php_amqp_socket_stream_ops = *stream->ops;
        php_amqp_socket_stream_ops.close = php_amqp_socket_stream_close;
        php_amqp_socket_stream_ops.label = "amqp_socket";
    }
    stream->ops = &php_amqp_socket_stream_ops;

    php_stream_to_zval(stream, return_value);
}
/* }}} */

/* {{{ proto bool AMQPConnectionInternals::isDataPending() */
static PHP_METHOD(amqp_connection_internals_class, isDataPending)
{
    zval rv;
    amqp_connection_object *connection;

    PHP_AMQP_NOPARAMS()

    connection = PHP_AMQP_GET_CONNECTION(PHP_AMQP_READ_THIS_PROP("connection"));

    if (connection->connection_resource == NULL || !connection->connection_resource->is_connected) {
        RETURN_FALSE;
    }

    RETURN_BOOL(
        amqp_frames_enqueued(connection->connection_resource->connection_state) ||
        amqp_data_in_buffer(connection->connection_resource->connection_state)
    );
}
/* }}} */

/* {{{ proto void AMQPConnectionInternals::sendHeartbeat() */
static PHP_METHOD(amqp_connection_internals_class, sendHeartbeat)
{
    zval rv;
    amqp_connection_object *connection;
    amqp_frame_t frame;
    int status;

    PHP_AMQP_NOPARAMS()

    connection = PHP_AMQP_GET_CONNECTION(PHP_AMQP_READ_THIS_PROP("connection"));
    PHP_AMQP_VERIFY_CONNECTION(connection, "Could not send heartbeat.");

    frame.frame_type = AMQP_FRAME_HEARTBEAT;
    frame.channel = 0;

#if !defined(PHP_WIN32) && !defined(SO_NOSIGPIPE)
    php_amqp_sigpipe_guard guard;
    php_amqp_block_sigpipe(&guard);
#endif

    status = amqp_send_frame(connection->connection_resource->connection_state, &frame);

#if !defined(PHP_WIN32) && !defined(SO_NOSIGPIPE)
    php_amqp_restore_sigpipe(&guard, status != AMQP_STATUS_OK);
#endif

    if (status != AMQP_STATUS_OK) {
        /* Emulate library error */
        amqp_rpc_reply_t res;
        res.reply_type = AMQP_RESPONSE_LIBRARY_EXCEPTION;
        res.library_error = status;

        php_amqp_error(res, &PHP_AMQP_G(error_message), connection->connection_resource, NULL);

        php_amqp_zend_throw_exception(
            res,
            amqp_connection_exception_class_entry,
            PHP_AMQP_G(error_message),
            PHP_AMQP_G(error_code)
        );
        return;
    }
}
/* }}} */

ZEND_BEGIN_ARG_INFO_EX(arginfo_amqp_connection_internals_class__construct, ZEND_SEND_BY_VAL, ZEND_RETURN_VALUE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_INFO_EX(arginfo_amqp_connection_internals_class_getSocket, ZEND_SEND_BY_VAL, ZEND_RETURN_VALUE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(
    arginfo_amqp_connection_internals_class_isDataPending,
    ZEND_SEND_BY_VAL,
    0,
    _IS_BOOL,
    0
)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(
    arginfo_amqp_connection_internals_class_sendHeartbeat,
    ZEND_SEND_BY_VAL,
    0,
    IS_VOID,
    0
)
ZEND_END_ARG_INFO()

zend_function_entry amqp_connection_internals_class_functions[] = {
    PHP_ME(amqp_connection_internals_class, __construct, 	arginfo_amqp_connection_internals_class__construct,	ZEND_ACC_PRIVATE)
    PHP_ME(amqp_connection_internals_class, getSocket, 	arginfo_amqp_connection_internals_class_getSocket,	ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_internals_class, isDataPending, 	arginfo_amqp_connection_internals_class_isDataPending,	ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_internals_class, sendHeartbeat, 	arginfo_amqp_connection_internals_class_sendHeartbeat,	ZEND_ACC_PUBLIC)

    {NULL, NULL, NULL}
};

PHP_MINIT_FUNCTION(amqp_connection_internals)
{
    zend_class_entry ce;

    INIT_CLASS_ENTRY(ce, "AMQPConnectionInternals", amqp_connection_internals_class_functions);
    this_ce = zend_register_internal_class(&ce);
    this_ce->ce_flags |= ZEND_ACC_FINAL;
#if PHP_VERSION_ID >= 80100
    this_ce->ce_flags |= ZEND_ACC_NOT_SERIALIZABLE;
#else
    this_ce->serialize = zend_class_serialize_deny;
    this_ce->unserialize = zend_class_unserialize_deny;
#endif

    PHP_AMQP_DECLARE_TYPED_PROPERTY_OBJ(this_ce, "connection", ZEND_ACC_PRIVATE, AMQPConnection, 0);

    return SUCCESS;
}
