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

#ifdef PHP_WIN32
    #include <stdint.h>
    #include "win32/signal.h"
#else
    #include <signal.h>
    #include <stdint.h>
#endif
#if HAVE_LIBRABBITMQ_NEW_LAYOUT
    #include <rabbitmq-c/amqp.h>
#else
    #include <amqp.h>
#endif

#include "php_amqp.h"
#include "amqp_connection.h"
#include "amqp_connection_info.h"
#include "amqp_connection_io.h"
#include "amqp_connection_pool.h"

zend_class_entry *amqp_connection_pool_class_entry;
zend_class_entry *amqp_pooled_connection_class_entry;

static zend_object_handlers amqp_connection_pool_object_handlers;
static zend_object_handlers amqp_pooled_connection_object_handlers;

typedef struct _amqp_connection_pool_object {
    HashTable connections; /* AMQP\Connection objects by php_amqp_connection_info_key() */
    zend_object zo;
} amqp_connection_pool_object;

static inline amqp_connection_pool_object *php_amqp_connection_pool_object_fetch(zend_object *obj)
{
    return (amqp_connection_pool_object *) ((char *) obj - offsetof(amqp_connection_pool_object, zo));
}

#define PHP_AMQP_POOLED_CONNECTION_IS_CONNECTED(connection)                                                            \
    ((connection)->connection_resource && (connection)->connection_resource->is_connected &&                           \
     !php_amqp_connection_resource_is_foreign((connection)->connection_resource))

static zend_object *php_amqp_pooled_connection_info(zend_object *connection)
{
    zval rv;
    zval *info =
        zend_read_property(amqp_pooled_connection_class_entry, connection, ZEND_STRL("connectionInfo"), 0, &rv);

    return Z_OBJ_P(info);
}

static void php_amqp_pooled_connection_close(amqp_connection_object *connection)
{
    if (!connection->connection_resource) {
        return;
    }

    if (connection->connection_resource->is_persistent ||
        php_amqp_connection_resource_is_foreign(connection->connection_resource)) {
        /* Also drops a persistent resource from the persistent list */
        php_amqp_disconnect_force(connection->connection_resource);
    } else {
        php_amqp_disconnect(connection->connection_resource);
    }
}

/* AMQP\Connection */

static zend_object *amqp_pooled_connection_ctor(zend_class_entry *ce)
{
    amqp_connection_object *connection =
        (amqp_connection_object *) ecalloc(1, sizeof(amqp_connection_object) + zend_object_properties_size(ce));

    zend_object_std_init(&connection->zo, ce);
    object_properties_init(&connection->zo, ce);

    connection->zo.handlers = &amqp_pooled_connection_object_handlers;

    return &connection->zo;
}

/* {{{ proto AMQP\Connection::__construct()
Only AMQP\ConnectionPool::connect() creates instances */
static PHP_METHOD(amqp_pooled_connection_class, __construct) { PHP_AMQP_NOPARAMS() }
/* }}} */

/* {{{ proto AMQP\ConnectionInfo AMQP\Connection::getConnectionInfo() */
static PHP_METHOD(amqp_pooled_connection_class, getConnectionInfo)
{
    PHP_AMQP_NOPARAMS()

    RETURN_OBJ_COPY(php_amqp_pooled_connection_info(Z_OBJ_P(ZEND_THIS)));
}
/* }}} */

/* {{{ proto bool AMQP\Connection::isConnected() */
static PHP_METHOD(amqp_pooled_connection_class, isConnected)
{
    PHP_AMQP_NOPARAMS()

    RETURN_BOOL(PHP_AMQP_POOLED_CONNECTION_IS_CONNECTED(PHP_AMQP_GET_CONNECTION(ZEND_THIS)));
}
/* }}} */

/* Releases a connection the pool no longer indexes */
static void php_amqp_connection_pool_forget(amqp_connection_pool_object *pool, zend_string *key)
{
    zval *connection = zend_hash_find(&pool->connections, key);

    if (connection && PHP_AMQP_GET_CONNECTION(connection)->pool == &pool->zo) {
        PHP_AMQP_GET_CONNECTION(connection)->pool = NULL;
    }

    zend_hash_del(&pool->connections, key);
}

typedef int (*php_amqp_timeout_setter)(amqp_connection_resource *resource, double timeout);

static void php_amqp_pooled_connection_adjust_timeout(
    zval *this_zv,
    double timeout,
    php_amqp_connection_info_field field,
    php_amqp_timeout_setter setter,
    const char *error
)
{
    amqp_connection_object *connection;
    amqp_connection_pool_object *pool = NULL;
    zend_object *current;
    zend_string *current_key = NULL;
    zend_string *key = NULL;
    zval *existing;
    zval value;
    zval info;

    if (!php_amqp_is_valid_timeout(timeout)) {
        zend_argument_value_error(1, "must be greater than or equal to 0");
        return;
    }

    connection = PHP_AMQP_GET_CONNECTION(this_zv);
    PHP_AMQP_VERIFY_CONNECTION(connection, error);

    current = php_amqp_pooled_connection_info(Z_OBJ_P(this_zv));
    if (zval_get_double(PHP_AMQP_CONNECTION_INFO_PROP(current, field)) == timeout) {
        return;
    }

    ZVAL_DOUBLE(&value, timeout);
    php_amqp_connection_info_with(current, field, &value, &info);

    if (connection->pool) {
        /* The pool hands out connections by their effective connection info, so the adjusted one moves to its new key */
        pool = php_amqp_connection_pool_object_fetch(connection->pool);
        current_key = php_amqp_connection_info_key(current);
        key = php_amqp_connection_info_key(Z_OBJ(info));

        existing = zend_hash_find(&pool->connections, key);
        if (existing && Z_OBJ_P(existing) != Z_OBJ_P(this_zv)) {
            if (PHP_AMQP_POOLED_CONNECTION_IS_CONNECTED(PHP_AMQP_GET_CONNECTION(existing))) {
                zend_throw_exception_ex(
                    amqp_connection_exception_class_entry,
                    0,
                    "%s The pool already holds another connection for the adjusted connection info.",
                    error
                );
                goto cleanup;
            }

            /* Lost or inherited from a parent process, replace it */
            php_amqp_pooled_connection_close(PHP_AMQP_GET_CONNECTION(existing));
            php_amqp_connection_pool_forget(pool, key);
        }
    }

    if (!setter(connection->connection_resource, timeout)) {
        php_amqp_disconnect_force(connection->connection_resource);
        goto cleanup;
    }

    zend_update_property(amqp_pooled_connection_class_entry, Z_OBJ_P(this_zv), ZEND_STRL("connectionInfo"), &info);

    if (pool) {
        existing = zend_hash_find(&pool->connections, current_key);
        if (existing && Z_OBJ_P(existing) == Z_OBJ_P(this_zv)) {
            zend_hash_del(&pool->connections, current_key);
        }

        Z_ADDREF_P(this_zv);
        zend_hash_add_new(&pool->connections, key, this_zv);
    }

cleanup:
    if (current_key) {
        zend_string_release(current_key);
    }
    if (key) {
        zend_string_release(key);
    }
    zval_ptr_dtor(&info);
}

/* {{{ proto void AMQP\Connection::adjustReadTimeout(float timeout) */
static PHP_METHOD(amqp_pooled_connection_class, adjustReadTimeout)
{
    double timeout;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "d", &timeout) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_pooled_connection_adjust_timeout(
        ZEND_THIS,
        timeout,
        PHP_AMQP_INFO_READ_TIMEOUT,
        php_amqp_set_resource_read_timeout,
        "Could not adjust read timeout."
    );
}
/* }}} */

/* {{{ proto void AMQP\Connection::adjustWriteTimeout(float timeout) */
static PHP_METHOD(amqp_pooled_connection_class, adjustWriteTimeout)
{
    double timeout;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "d", &timeout) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_pooled_connection_adjust_timeout(
        ZEND_THIS,
        timeout,
        PHP_AMQP_INFO_WRITE_TIMEOUT,
        php_amqp_set_resource_write_timeout,
        "Could not adjust write timeout."
    );
}
/* }}} */

/* {{{ proto void AMQP\Connection::adjustRpcTimeout(float timeout) */
static PHP_METHOD(amqp_pooled_connection_class, adjustRpcTimeout)
{
    double timeout;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "d", &timeout) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_pooled_connection_adjust_timeout(
        ZEND_THIS,
        timeout,
        PHP_AMQP_INFO_RPC_TIMEOUT,
        php_amqp_set_resource_rpc_timeout,
        "Could not adjust RPC timeout."
    );
}
/* }}} */

/* {{{ proto int AMQP\Connection::getUsedChannels() */
static PHP_METHOD(amqp_pooled_connection_class, getUsedChannels)
{
    amqp_connection_object *connection;

    PHP_AMQP_NOPARAMS()

    connection = PHP_AMQP_GET_CONNECTION(ZEND_THIS);

    RETURN_LONG(PHP_AMQP_POOLED_CONNECTION_IS_CONNECTED(connection) ? connection->connection_resource->used_slots : 0);
}
/* }}} */

/* {{{ proto int AMQP\Connection::getMaxChannels()
Negotiated with the broker, the requested value while not connected */
static PHP_METHOD(amqp_pooled_connection_class, getMaxChannels)
{
    amqp_connection_object *connection;

    PHP_AMQP_NOPARAMS()

    connection = PHP_AMQP_GET_CONNECTION(ZEND_THIS);

    if (PHP_AMQP_POOLED_CONNECTION_IS_CONNECTED(connection)) {
        RETURN_LONG(connection->connection_resource->max_slots);
    }

    RETURN_COPY(PHP_AMQP_CONNECTION_INFO_PROP(
        php_amqp_pooled_connection_info(Z_OBJ_P(ZEND_THIS)),
        PHP_AMQP_INFO_MAXIMUM_CHANNEL_COUNT
    ));
}
/* }}} */

/* {{{ proto int AMQP\Connection::getMaxFrameSize()
Negotiated with the broker, the requested value while not connected */
static PHP_METHOD(amqp_pooled_connection_class, getMaxFrameSize)
{
    amqp_connection_object *connection;

    PHP_AMQP_NOPARAMS()

    connection = PHP_AMQP_GET_CONNECTION(ZEND_THIS);

    if (PHP_AMQP_POOLED_CONNECTION_IS_CONNECTED(connection)) {
        RETURN_LONG(amqp_get_frame_max(connection->connection_resource->connection_state));
    }

    RETURN_COPY(PHP_AMQP_CONNECTION_INFO_PROP(
        php_amqp_pooled_connection_info(Z_OBJ_P(ZEND_THIS)),
        PHP_AMQP_INFO_MAXIMUM_FRAME_SIZE
    ));
}
/* }}} */

/* {{{ proto int AMQP\Connection::getHeartbeatInterval()
Negotiated with the broker, the requested value while not connected */
static PHP_METHOD(amqp_pooled_connection_class, getHeartbeatInterval)
{
    amqp_connection_object *connection;

    PHP_AMQP_NOPARAMS()

    connection = PHP_AMQP_GET_CONNECTION(ZEND_THIS);

    if (PHP_AMQP_POOLED_CONNECTION_IS_CONNECTED(connection)) {
        RETURN_LONG(amqp_get_heartbeat(connection->connection_resource->connection_state));
    }

    RETURN_COPY(PHP_AMQP_CONNECTION_INFO_PROP(
        php_amqp_pooled_connection_info(Z_OBJ_P(ZEND_THIS)),
        PHP_AMQP_INFO_HEARTBEAT_INTERVAL
    ));
}
/* }}} */

/* {{{ proto AMQP\ConnectionIO AMQP\Connection::io() */
static PHP_METHOD(amqp_pooled_connection_class, io)
{
    PHP_AMQP_NOPARAMS()

    object_init_ex(return_value, amqp_connection_io_class_entry);
    zend_update_property(amqp_connection_io_class_entry, Z_OBJ_P(return_value), ZEND_STRL("connection"), ZEND_THIS);
}
/* }}} */

ZEND_BEGIN_ARG_INFO_EX(arginfo_amqp_pooled_connection_class__construct, ZEND_SEND_BY_VAL, ZEND_RETURN_VALUE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(
    arginfo_amqp_pooled_connection_class_getConnectionInfo,
    ZEND_SEND_BY_VAL,
    0,
    AMQP\\ConnectionInfo,
    0
)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(
    arginfo_amqp_pooled_connection_class_isConnected,
    ZEND_SEND_BY_VAL,
    0,
    _IS_BOOL,
    0
)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(
    arginfo_amqp_pooled_connection_class_adjustTimeout,
    ZEND_SEND_BY_VAL,
    1,
    IS_VOID,
    0
)
    ZEND_ARG_TYPE_INFO(0, timeout, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_pooled_connection_class_getLong, ZEND_SEND_BY_VAL, 0, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(
    arginfo_amqp_pooled_connection_class_io,
    ZEND_SEND_BY_VAL,
    0,
    AMQP\\ConnectionIO,
    0
)
ZEND_END_ARG_INFO()

zend_function_entry amqp_pooled_connection_class_functions[] = {
    PHP_ME(amqp_pooled_connection_class, __construct, arginfo_amqp_pooled_connection_class__construct, ZEND_ACC_PRIVATE)
    PHP_ME(amqp_pooled_connection_class, getConnectionInfo, arginfo_amqp_pooled_connection_class_getConnectionInfo, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_pooled_connection_class, isConnected, arginfo_amqp_pooled_connection_class_isConnected, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_pooled_connection_class, adjustReadTimeout, arginfo_amqp_pooled_connection_class_adjustTimeout, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_pooled_connection_class, adjustWriteTimeout, arginfo_amqp_pooled_connection_class_adjustTimeout, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_pooled_connection_class, adjustRpcTimeout, arginfo_amqp_pooled_connection_class_adjustTimeout, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_pooled_connection_class, getUsedChannels, arginfo_amqp_pooled_connection_class_getLong, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_pooled_connection_class, getMaxChannels, arginfo_amqp_pooled_connection_class_getLong, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_pooled_connection_class, getMaxFrameSize, arginfo_amqp_pooled_connection_class_getLong, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_pooled_connection_class, getHeartbeatInterval, arginfo_amqp_pooled_connection_class_getLong, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_pooled_connection_class, io, arginfo_amqp_pooled_connection_class_io, ZEND_ACC_PUBLIC)

    {NULL, NULL, NULL}
};

/* AMQP\ConnectionPool */

static zend_object *amqp_connection_pool_ctor(zend_class_entry *ce)
{
    amqp_connection_pool_object *pool = (amqp_connection_pool_object *)
        ecalloc(1, sizeof(amqp_connection_pool_object) + zend_object_properties_size(ce));

    zend_object_std_init(&pool->zo, ce);
    object_properties_init(&pool->zo, ce);
    zend_hash_init(&pool->connections, 0, NULL, ZVAL_PTR_DTOR, 0);

    pool->zo.handlers = &amqp_connection_pool_object_handlers;

    return &pool->zo;
}

static void amqp_connection_pool_free(zend_object *object)
{
    amqp_connection_pool_object *pool = php_amqp_connection_pool_object_fetch(object);
    zval *connection;

    ZEND_HASH_FOREACH_VAL(&pool->connections, connection)
        if (PHP_AMQP_GET_CONNECTION(connection)->pool == object) {
            PHP_AMQP_GET_CONNECTION(connection)->pool = NULL;
        }
    ZEND_HASH_FOREACH_END();

    /* Connections nobody else holds are released: transient ones close, persistent ones stay open for reuse */
    zend_hash_destroy(&pool->connections);
    zend_object_std_dtor(&pool->zo);
}

static HashTable *amqp_connection_pool_gc(zend_object *object, zval **table, int *n)
{
    amqp_connection_pool_object *pool = php_amqp_connection_pool_object_fetch(object);
    zend_get_gc_buffer *gc_buffer = zend_get_gc_buffer_create();
    zval *connection;

    ZEND_HASH_FOREACH_VAL(&pool->connections, connection)
        zend_get_gc_buffer_add_zval(gc_buffer, connection);
    ZEND_HASH_FOREACH_END ();

    zend_get_gc_buffer_use(gc_buffer, table, n);

    return zend_std_get_properties(object);
}

/* {{{ proto AMQP\ConnectionPool::__construct() */
static PHP_METHOD(amqp_connection_pool_class, __construct) { PHP_AMQP_NOPARAMS() }
/* }}} */

/* {{{ proto AMQP\Connection AMQP\ConnectionPool::connect(AMQP\ConnectionInfo connectionInfo)
Returns the open connection of this pool for an equal connection info, or opens a new one */
static PHP_METHOD(amqp_connection_pool_class, connect)
{
    zend_object *info;
    amqp_connection_pool_object *pool;
    amqp_connection_object *connection;
    amqp_connection_params params;
    zend_string *key;
    zval *existing;
    zval *info_zv;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "O", &info_zv, amqp_connection_info_class_entry) == FAILURE) {
        RETURN_THROWS();
    }

    info = Z_OBJ_P(info_zv);
    pool = php_amqp_connection_pool_object_fetch(Z_OBJ_P(ZEND_THIS));
    key = php_amqp_connection_info_key(info);

    existing = zend_hash_find(&pool->connections, key);
    if (existing) {
        if (PHP_AMQP_POOLED_CONNECTION_IS_CONNECTED(PHP_AMQP_GET_CONNECTION(existing))) {
            zend_string_release(key);
            RETURN_COPY(existing);
        }

        /* Lost or inherited from a parent process, replace it */
        php_amqp_pooled_connection_close(PHP_AMQP_GET_CONNECTION(existing));
        php_amqp_connection_pool_forget(pool, key);
    }

    object_init_ex(return_value, amqp_pooled_connection_class_entry);
    zend_update_property(
        amqp_pooled_connection_class_entry,
        Z_OBJ_P(return_value),
        ZEND_STRL("connectionInfo"),
        info_zv
    );

    connection = PHP_AMQP_GET_CONNECTION(return_value);
    php_amqp_connection_info_to_params(info, &params);

    if (!php_amqp_connect_with_params(
            connection,
            &params,
            Z_TYPE_P(PHP_AMQP_CONNECTION_INFO_PROP(info, PHP_AMQP_INFO_PERSISTENT)) == IS_TRUE
        )) {
        zend_string_release(key);
        zval_ptr_dtor(return_value);
        ZVAL_NULL(return_value);
        if (!EG(exception)) {
            zend_throw_exception(amqp_connection_exception_class_entry, "Could not connect.", 0);
        }
        RETURN_THROWS();
    }

    connection->pool = Z_OBJ_P(ZEND_THIS);
    Z_ADDREF_P(return_value);
    zend_hash_add_new(&pool->connections, key, return_value);
    zend_string_release(key);
}
/* }}} */

/* {{{ proto void AMQP\ConnectionPool::disconnect(AMQP\Connection connection)
Closes the connection, including a persistent one, and removes it from the pool */
static PHP_METHOD(amqp_connection_pool_class, disconnect)
{
    zval *connection_zv;
    amqp_connection_object *connection;
    amqp_connection_pool_object *pool;
    zend_string *key;
    zval *existing;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "O", &connection_zv, amqp_pooled_connection_class_entry) == FAILURE) {
        RETURN_THROWS();
    }

    connection = PHP_AMQP_GET_CONNECTION(connection_zv);
    if (!connection->pool) {
        /* A connection can outlive its pool. */
        php_amqp_pooled_connection_close(connection);
        return;
    }

    pool = php_amqp_connection_pool_object_fetch(Z_OBJ_P(ZEND_THIS));
    key = php_amqp_connection_info_key(php_amqp_pooled_connection_info(Z_OBJ_P(connection_zv)));
    existing = zend_hash_find(&pool->connections, key);
    if (!existing || Z_OBJ_P(existing) != Z_OBJ_P(connection_zv)) {
        zend_string_release(key);
        zend_throw_exception(
            amqp_connection_exception_class_entry,
            "Could not disconnect. The connection belongs to another pool.",
            0
        );
        RETURN_THROWS();
    }

    php_amqp_pooled_connection_close(connection);
    php_amqp_connection_pool_forget(pool, key);
    zend_string_release(key);
}
/* }}} */

ZEND_BEGIN_ARG_INFO_EX(arginfo_amqp_connection_pool_class__construct, ZEND_SEND_BY_VAL, ZEND_RETURN_VALUE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(
    arginfo_amqp_connection_pool_class_connect,
    ZEND_SEND_BY_VAL,
    1,
    AMQP\\Connection,
    0
)
    ZEND_ARG_OBJ_INFO(0, connectionInfo, AMQP\\ConnectionInfo, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_connection_pool_class_disconnect, ZEND_SEND_BY_VAL, 1, IS_VOID, 0)
    ZEND_ARG_OBJ_INFO(0, connection, AMQP\\Connection, 0)
ZEND_END_ARG_INFO()

zend_function_entry amqp_connection_pool_class_functions[] = {
    PHP_ME(amqp_connection_pool_class, __construct, arginfo_amqp_connection_pool_class__construct, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_pool_class, connect, arginfo_amqp_connection_pool_class_connect, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_pool_class, disconnect, arginfo_amqp_connection_pool_class_disconnect, ZEND_ACC_PUBLIC)

    {NULL, NULL, NULL}
};

PHP_MINIT_FUNCTION(amqp_connection_pool)
{
    zend_class_entry ce;

    INIT_NS_CLASS_ENTRY(ce, "AMQP", "Connection", amqp_pooled_connection_class_functions);
    ce.create_object = amqp_pooled_connection_ctor;
    amqp_pooled_connection_class_entry = zend_register_internal_class(&ce);
    amqp_pooled_connection_class_entry->ce_flags |= ZEND_ACC_FINAL | ZEND_ACC_NOT_SERIALIZABLE;

    PHP_AMQP_DECLARE_TYPED_PROPERTY_OBJ(
        amqp_pooled_connection_class_entry,
        "connectionInfo",
        ZEND_ACC_PRIVATE,
        "AMQP\\ConnectionInfo",
        0
    );

    memcpy(&amqp_pooled_connection_object_handlers, zend_get_std_object_handlers(), sizeof(zend_object_handlers));
    amqp_pooled_connection_object_handlers.offset = offsetof(amqp_connection_object, zo);
    amqp_pooled_connection_object_handlers.free_obj = amqp_connection_free;
    amqp_pooled_connection_object_handlers.clone_obj = NULL;

    INIT_NS_CLASS_ENTRY(ce, "AMQP", "ConnectionPool", amqp_connection_pool_class_functions);
    ce.create_object = amqp_connection_pool_ctor;
    amqp_connection_pool_class_entry = zend_register_internal_class(&ce);
    amqp_connection_pool_class_entry->ce_flags |= ZEND_ACC_FINAL | ZEND_ACC_NOT_SERIALIZABLE;

    memcpy(&amqp_connection_pool_object_handlers, zend_get_std_object_handlers(), sizeof(zend_object_handlers));
    amqp_connection_pool_object_handlers.offset = offsetof(amqp_connection_pool_object, zo);
    amqp_connection_pool_object_handlers.free_obj = amqp_connection_pool_free;
    amqp_connection_pool_object_handlers.get_gc = amqp_connection_pool_gc;
    amqp_connection_pool_object_handlers.clone_obj = NULL;

    return SUCCESS;
}
