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
#include "amqp_connection_io.h"

zend_class_entry *amqp_connection_io_class_entry;
#define this_ce amqp_connection_io_class_entry

/* {{{ proto AMQPConnectionIO::__construct()
Only AMQPConnection::io() creates instances */
static PHP_METHOD(amqp_connection_io_class, __construct) { PHP_AMQP_NOPARAMS() }
/* }}} */

/* Shared by a connection resource and the streams created for it. Invalidated when the connection object releases
 * the resource, before librabbitmq closes the descriptor and the OS can hand it out again */
struct _amqp_stream_lifetime {
    uint32_t refcount;
    bool is_valid;
};

/* The socket ops expect php_netstream_data_t first */
typedef struct {
    php_netstream_data_t sock;
    amqp_stream_lifetime *lifetime;
} php_amqp_socket_stream_data;

#define PHP_AMQP_SOCKET_STREAM_IS_VALID(stream)                                                                        \
    (((php_amqp_socket_stream_data *) (stream)->abstract)->lifetime->is_valid)

static void php_amqp_stream_lifetime_release(amqp_stream_lifetime *lifetime)
{
    if (--lifetime->refcount == 0) {
        pefree(lifetime, 1);
    }
}

void php_amqp_invalidate_streams(amqp_connection_resource *resource)
{
    if (resource->stream_lifetime == NULL) {
        return;
    }

    resource->stream_lifetime->is_valid = false;
    php_amqp_stream_lifetime_release(resource->stream_lifetime);
    resource->stream_lifetime = NULL;
}

/* Socket stream ops for a descriptor librabbitmq owns: selecting works, but reading, writing, shutting down,
 * changing the blocking mode or handing out the descriptor would corrupt the connection, and closing leaves the
 * descriptor open. This guards against accidents only: socket_import_stream() and php://fd/ can still bypass it.
 * Once the connection is released, the descriptor may belong to another socket, so every op except closing fails */
static php_stream_ops php_amqp_socket_stream_ops;

static ssize_t php_amqp_socket_stream_read(php_stream *stream, char *buf, size_t count)
{
    php_error_docref(NULL, E_WARNING, "Reading from the AMQP connection stream is not allowed");
    return -1;
}

static ssize_t php_amqp_socket_stream_write(php_stream *stream, const char *buf, size_t count)
{
    php_error_docref(NULL, E_WARNING, "Writing to the AMQP connection stream is not allowed");
    return -1;
}

static int php_amqp_socket_stream_set_option(php_stream *stream, int option, int value, void *ptrparam)
{
    /* Reports a stale stream as EOF, as PHP_STREAM_OPTION_CHECK_LIVENESS would peek at the reused descriptor */
    if (!PHP_AMQP_SOCKET_STREAM_IS_VALID(stream)) {
        return PHP_STREAM_OPTION_RETURN_ERR;
    }

    if (option == PHP_STREAM_OPTION_BLOCKING) {
        php_error_docref(NULL, E_WARNING, "Changing the blocking mode of the AMQP connection stream is not allowed");
        return PHP_STREAM_OPTION_RETURN_ERR;
    }

    /* stream_socket_recvfrom(), stream_socket_sendto() and stream_socket_shutdown() bypass the read and write ops */
    if (option == PHP_STREAM_OPTION_XPORT_API) {
        php_stream_xport_param *xparam = (php_stream_xport_param *) ptrparam;

        if (xparam->op != STREAM_XPORT_OP_GET_NAME && xparam->op != STREAM_XPORT_OP_GET_PEER_NAME) {
            php_error_docref(NULL, E_WARNING, "This socket operation is not allowed on the AMQP connection stream");
            return PHP_STREAM_OPTION_RETURN_ERR;
        }
    }

    return php_stream_socket_ops.set_option(stream, option, value, ptrparam);
}

/* Only stream_select() and socket_import_stream() get the descriptor. Others, like proc_open() or curl's file
 * options, could read or write it */
static int php_amqp_socket_stream_cast(php_stream *stream, int castas, void **ret)
{
    if (castas != PHP_STREAM_AS_FD_FOR_SELECT && castas != PHP_STREAM_AS_SOCKETD) {
        return FAILURE;
    }

    if (!PHP_AMQP_SOCKET_STREAM_IS_VALID(stream)) {
        php_error_docref(NULL, E_WARNING, "The AMQP connection of this stream is closed, get a new stream");
        return FAILURE;
    }

    return php_stream_socket_ops.cast(stream, castas, ret);
}

static int php_amqp_socket_stream_stat(php_stream *stream, php_stream_statbuf *ssb)
{
    if (!PHP_AMQP_SOCKET_STREAM_IS_VALID(stream)) {
        return -1;
    }

    return php_stream_socket_ops.stat(stream, ssb);
}

static int php_amqp_socket_stream_close(php_stream *stream, int close_handle)
{
    php_amqp_socket_stream_data *data = (php_amqp_socket_stream_data *) stream->abstract;

    php_amqp_stream_lifetime_release(data->lifetime);
    pefree(data, stream->is_persistent);
    return 0;
}

/* {{{ proto resource|null AMQPConnectionIO::getStream() */
static PHP_METHOD(amqp_connection_io_class, getStream)
{
    zval rv;
    amqp_connection_object *connection;
    amqp_connection_resource *resource;
    amqp_socket_t *socket;
    php_stream *stream;
    php_amqp_socket_stream_data *data;

    PHP_AMQP_NOPARAMS()

    connection = PHP_AMQP_GET_CONNECTION(PHP_AMQP_READ_THIS_PROP("connection"));
    resource = connection->connection_resource;

    /* A connection inherited from the parent process reports as not connected, see AMQPConnection::isConnected() */
    if (resource == NULL || !resource->is_connected || php_amqp_connection_resource_is_foreign(resource)) {
        RETURN_NULL();
    }

    socket = amqp_get_socket(resource->connection_state);
    if (socket == NULL || amqp_socket_get_sockfd(socket) < 0) {
        RETURN_NULL();
    }

    stream = php_stream_sock_open_from_socket((php_socket_t) amqp_socket_get_sockfd(socket), NULL);
    if (stream == NULL) {
        RETURN_NULL();
    }

    if (resource->stream_lifetime == NULL) {
        resource->stream_lifetime = pemalloc(sizeof(amqp_stream_lifetime), 1);
        resource->stream_lifetime->refcount = 1;
        resource->stream_lifetime->is_valid = true;
    }

    data = pemalloc(sizeof(php_amqp_socket_stream_data), stream->is_persistent);
    data->sock = *(php_netstream_data_t *) stream->abstract;
    data->lifetime = resource->stream_lifetime;
    data->lifetime->refcount++;
    pefree(stream->abstract, stream->is_persistent);

    stream->abstract = data;
    stream->ops = &php_amqp_socket_stream_ops;

    php_stream_to_zval(stream, return_value);
}
/* }}} */

/* {{{ proto bool AMQPConnectionIO::hasBufferedInput() */
static PHP_METHOD(amqp_connection_io_class, hasBufferedInput)
{
    zval rv;
    amqp_connection_object *connection;

    PHP_AMQP_NOPARAMS()

    connection = PHP_AMQP_GET_CONNECTION(PHP_AMQP_READ_THIS_PROP("connection"));

    if (connection->connection_resource == NULL || !connection->connection_resource->is_connected ||
        php_amqp_connection_resource_is_foreign(connection->connection_resource)) {
        RETURN_FALSE;
    }

    RETURN_BOOL(
        amqp_frames_enqueued(connection->connection_resource->connection_state) ||
        amqp_data_in_buffer(connection->connection_resource->connection_state)
    );
}
/* }}} */

/* {{{ proto void AMQPConnectionIO::sendHeartbeat() */
static PHP_METHOD(amqp_connection_io_class, sendHeartbeat)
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

ZEND_BEGIN_ARG_INFO_EX(arginfo_amqp_connection_io_class__construct, ZEND_SEND_BY_VAL, ZEND_RETURN_VALUE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_INFO_EX(arginfo_amqp_connection_io_class_getStream, ZEND_SEND_BY_VAL, ZEND_RETURN_VALUE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(
    arginfo_amqp_connection_io_class_hasBufferedInput,
    ZEND_SEND_BY_VAL,
    0,
    _IS_BOOL,
    0
)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_connection_io_class_sendHeartbeat, ZEND_SEND_BY_VAL, 0, IS_VOID, 0)
ZEND_END_ARG_INFO()

zend_function_entry amqp_connection_io_class_functions[] = {
    PHP_ME(amqp_connection_io_class, __construct, 	arginfo_amqp_connection_io_class__construct,	ZEND_ACC_PRIVATE)
    PHP_ME(amqp_connection_io_class, getStream, 	arginfo_amqp_connection_io_class_getStream,	ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_io_class, hasBufferedInput, 	arginfo_amqp_connection_io_class_hasBufferedInput,	ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_io_class, sendHeartbeat, 	arginfo_amqp_connection_io_class_sendHeartbeat,	ZEND_ACC_PUBLIC)

    {NULL, NULL, NULL}
};

PHP_MINIT_FUNCTION(amqp_connection_io)
{
    zend_class_entry ce;

    INIT_CLASS_ENTRY(ce, "AMQPConnectionIO", amqp_connection_io_class_functions);
    this_ce = zend_register_internal_class(&ce);
    this_ce->ce_flags |= ZEND_ACC_FINAL;
#if PHP_VERSION_ID >= 80100
    this_ce->ce_flags |= ZEND_ACC_NOT_SERIALIZABLE;
#else
    this_ce->serialize = zend_class_serialize_deny;
    this_ce->unserialize = zend_class_unserialize_deny;
#endif

    PHP_AMQP_DECLARE_TYPED_PROPERTY_OBJ(this_ce, "connection", ZEND_ACC_PRIVATE, AMQPConnection, 0);

    /* Set up once, before requests can create streams concurrently. The socket ops share their functions with the
     * generic socket ops php_stream_sock_open_from_socket() uses, which are not exported */
    php_amqp_socket_stream_ops = php_stream_socket_ops;
    php_amqp_socket_stream_ops.cast = php_amqp_socket_stream_cast;
    php_amqp_socket_stream_ops.read = php_amqp_socket_stream_read;
    php_amqp_socket_stream_ops.write = php_amqp_socket_stream_write;
    php_amqp_socket_stream_ops.stat = php_amqp_socket_stream_stat;
    php_amqp_socket_stream_ops.set_option = php_amqp_socket_stream_set_option;
    php_amqp_socket_stream_ops.close = php_amqp_socket_stream_close;
    php_amqp_socket_stream_ops.label = "amqp_socket";

    return SUCCESS;
}
