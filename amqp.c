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
#include "php_ini.h"
#include "ext/standard/info.h"
#include "zend_ini.h"
#include "zend_exceptions.h"

#ifdef PHP_WIN32
    #include <stdint.h>
    #include "win32/signal.h"
#else
    #include <stdint.h>
    #include <signal.h>
#endif

#if HAVE_LIBRABBITMQ_NEW_LAYOUT
    #include <rabbitmq-c/amqp.h>
    #include <rabbitmq-c/framing.h>
#else
    #include <amqp.h>
    #include <amqp_framing.h>
#endif

#include "php_amqp.h"
#include "amqp_deprecated_aliases.h"
#include "amqp_connection.h"
#include "amqp_basic_properties.h"
#include "amqp_connection_resource.h"
#include "amqp_channel.h"
#include "amqp_envelope.h"
#include "amqp_envelope_exception.h"
#include "amqp_exchange.h"
#include "amqp_queue.h"
#include "amqp_value.h"
#include "amqp_timestamp.h"
#include "amqp_connection_io.h"
#include "amqp_enums.h"
#include "amqp_flags.h"
#include "amqp_connection_info.h"
#include "amqp_connection_pool.h"
#include "amqp_decimal.h"
#include "amqp_header_table.h"

#ifdef PHP_WIN32
    #include "win32/unistd.h"
#else
    #include <unistd.h>
#endif

/* True global resources - no need for thread safety here */
zend_class_entry *amqp_exception_class_entry, *amqp_connection_exception_class_entry,
    *amqp_channel_exception_class_entry, *amqp_exchange_exception_class_entry, *amqp_queue_exception_class_entry,
    *amqp_value_exception_class_entry;

/* {{{ amqp_functions[]
*
*Every user visible function must have an entry in amqp_functions[].
*/
zend_function_entry amqp_functions[] = {
    {NULL, NULL, NULL}
};
/* }}} */

bool php_amqp_is_valid_identifier(zend_string *val)
{
    return ZSTR_LEN(val) > 0 && ZSTR_LEN(val) <= PHP_AMQP_MAX_IDENTIFIER_LENGTH;
}

bool php_amqp_is_valid_credential(zend_string *val)
{
    return ZSTR_LEN(val) > 0 && ZSTR_LEN(val) <= PHP_AMQP_MAX_CREDENTIALS_LENGTH;
}

bool php_amqp_is_valid_port(zend_long val) { return val >= PHP_AMQP_MIN_PORT && val <= PHP_AMQP_MAX_PORT; }

bool php_amqp_is_valid_timeout(double timeout)
{
#ifdef PHP_WIN32
    /* Socket options hold milliseconds in a DWORD. */
    return timeout >= 0 && timeout <= (double) UINT32_MAX / 1000.0;
#else
    return timeout >= 0 && timeout <= INT_MAX;
#endif
}

bool php_amqp_parse_verify(const char *text, size_t length, bool *verify)
{
    if (zend_binary_strcasecmp(text, length, ZEND_STRL("true")) == 0 ||
        zend_binary_strcasecmp(text, length, ZEND_STRL("on")) == 0 ||
        zend_binary_strcasecmp(text, length, ZEND_STRL("yes")) == 0 || (length == 1 && text[0] == '1')) {
        *verify = true;
        return true;
    }
    if (zend_binary_strcasecmp(text, length, ZEND_STRL("false")) == 0 ||
        zend_binary_strcasecmp(text, length, ZEND_STRL("off")) == 0 ||
        zend_binary_strcasecmp(text, length, ZEND_STRL("no")) == 0 || (length == 1 && text[0] == '0') || length == 0) {
        *verify = false;
        return true;
    }
    return false;
}

static ZEND_INI_MH(onUpdateVerify)
{
    bool verify;
    return new_value && php_amqp_parse_verify(ZSTR_VAL(new_value), ZSTR_LEN(new_value), &verify) ? SUCCESS : FAILURE;
}

bool php_amqp_is_valid_sasl_method(zend_long method)
{
    return method == AMQP_SASL_METHOD_PLAIN || method == AMQP_SASL_METHOD_EXTERNAL;
}

static ZEND_INI_MH(onUpdateSaslMethod)
{
    zend_long method;
    if (!new_value || is_numeric_string(ZSTR_VAL(new_value), ZSTR_LEN(new_value), &method, NULL, 0) != IS_LONG) {
        return FAILURE;
    }
    return php_amqp_is_valid_sasl_method(method) ? SUCCESS : FAILURE;
}

bool php_amqp_is_valid_channel_max(zend_long val) { return val > 0 && val <= PHP_AMQP_DEFAULT_CHANNEL_MAX; }

bool php_amqp_is_valid_frame_size_max(zend_long val) { return val > 0 && val <= PHP_AMQP_MAX_FRAME_SIZE; }

bool php_amqp_is_valid_heartbeat(zend_long val) { return val >= 0 && val <= PHP_AMQP_MAX_HEARTBEAT; }

bool php_amqp_is_valid_prefetch_size(zend_long val) { return val >= 0 && val <= PHP_AMQP_MAX_PREFETCH_SIZE; }

bool php_amqp_is_valid_prefetch_count(zend_long val) { return val >= 0 && val <= PHP_AMQP_MAX_PREFETCH_COUNT; }

static ZEND_INI_MH(onUpdateIdentifier)
{
    if (new_value != NULL && (!php_amqp_is_valid_identifier(new_value) || zend_str_has_nul_byte(new_value))) {
        return FAILURE;
    }

    return SUCCESS;
}

static ZEND_INI_MH(onUpdateCredentials)
{
    if (new_value != NULL && (!php_amqp_is_valid_credential(new_value) || zend_str_has_nul_byte(new_value))) {
        return FAILURE;
    }

    return SUCCESS;
}

static ZEND_INI_MH(onUpdatePath)
{
    if (new_value != NULL && zend_str_has_nul_byte(new_value)) {
        return FAILURE;
    }

    return SUCCESS;
}

static ZEND_INI_MH(onUpdatePort)
{
    zend_long val = zend_ini_parse_quantity_warn(new_value, entry->name);
    if (!php_amqp_is_valid_port(val)) {
        return FAILURE;
    }

    return SUCCESS;
}

static ZEND_INI_MH(onUpdateTimeout)
{
    if (!php_amqp_is_valid_timeout(zend_strtod(ZSTR_VAL(new_value), NULL))) {
        return FAILURE;
    }

    return SUCCESS;
}

static ZEND_INI_MH(onUpdateChannelMax)
{
    zend_long val = zend_ini_parse_quantity_warn(new_value, entry->name);
    if (!php_amqp_is_valid_channel_max(val)) {
        return FAILURE;
    }

    return SUCCESS;
}

static ZEND_INI_MH(onUpdateFrameSizeMax)
{
    zend_long val = zend_ini_parse_quantity_warn(new_value, entry->name);
    if (!php_amqp_is_valid_frame_size_max(val)) {
        return FAILURE;
    }

    return SUCCESS;
}

static ZEND_INI_MH(onUpdateHeartbeat)
{
    zend_long val = zend_ini_parse_quantity_warn(new_value, entry->name);
    if (!php_amqp_is_valid_heartbeat(val)) {
        return FAILURE;
    }

    return SUCCESS;
}

static ZEND_INI_MH(onUpdatePrefetchCount)
{
    zend_long val = zend_ini_parse_quantity_warn(new_value, entry->name);
    if (!php_amqp_is_valid_prefetch_count(val)) {
        return FAILURE;
    }

    return SUCCESS;
}

static ZEND_INI_MH(onUpdatePrefetchSize)
{
    zend_long val = zend_ini_parse_quantity_warn(new_value, entry->name);
    if (!php_amqp_is_valid_prefetch_size(val)) {
        return FAILURE;
    }

    return SUCCESS;
}

PHP_INI_BEGIN()
    PHP_INI_ENTRY("amqp.host", DEFAULT_HOST, PHP_INI_ALL, onUpdateIdentifier)
    PHP_INI_ENTRY("amqp.vhost", DEFAULT_VHOST, PHP_INI_ALL, onUpdateIdentifier)
    PHP_INI_ENTRY("amqp.port", DEFAULT_PORT, PHP_INI_ALL, onUpdatePort)
    PHP_INI_ENTRY("amqp.timeout", DEFAULT_TIMEOUT, PHP_INI_ALL, onUpdateTimeout)
    PHP_INI_ENTRY("amqp.read_timeout", DEFAULT_READ_TIMEOUT, PHP_INI_ALL, onUpdateTimeout)
    PHP_INI_ENTRY("amqp.write_timeout", DEFAULT_WRITE_TIMEOUT, PHP_INI_ALL, onUpdateTimeout)
    PHP_INI_ENTRY("amqp.connect_timeout", DEFAULT_CONNECT_TIMEOUT, PHP_INI_ALL, onUpdateTimeout)
    PHP_INI_ENTRY("amqp.rpc_timeout", DEFAULT_RPC_TIMEOUT, PHP_INI_ALL, onUpdateTimeout)
    PHP_INI_ENTRY("amqp.login", DEFAULT_LOGIN, PHP_INI_ALL, onUpdateCredentials)
    PHP_INI_ENTRY("amqp.password", DEFAULT_PASSWORD, PHP_INI_ALL, onUpdateCredentials)
    PHP_INI_ENTRY("amqp.auto_ack", DEFAULT_AUTOACK, PHP_INI_ALL, NULL)
    PHP_INI_ENTRY("amqp.prefetch_count", DEFAULT_PREFETCH_COUNT, PHP_INI_ALL, onUpdatePrefetchCount)
    PHP_INI_ENTRY("amqp.prefetch_size", DEFAULT_PREFETCH_SIZE, PHP_INI_ALL, onUpdatePrefetchSize)
    PHP_INI_ENTRY("amqp.global_prefetch_count", DEFAULT_GLOBAL_PREFETCH_COUNT, PHP_INI_ALL, onUpdatePrefetchCount)
    PHP_INI_ENTRY("amqp.global_prefetch_size", DEFAULT_GLOBAL_PREFETCH_SIZE, PHP_INI_ALL, onUpdatePrefetchSize)
    PHP_INI_ENTRY("amqp.channel_max", DEFAULT_CHANNEL_MAX, PHP_INI_ALL, onUpdateChannelMax)
    PHP_INI_ENTRY("amqp.frame_max", DEFAULT_FRAME_MAX, PHP_INI_ALL, onUpdateFrameSizeMax)
    PHP_INI_ENTRY("amqp.heartbeat", DEFAULT_HEARTBEAT, PHP_INI_ALL, onUpdateHeartbeat)
    PHP_INI_ENTRY("amqp.cacert", DEFAULT_CACERT, PHP_INI_ALL, onUpdatePath)
    PHP_INI_ENTRY("amqp.cert", DEFAULT_CERT, PHP_INI_ALL, onUpdatePath)
    PHP_INI_ENTRY("amqp.key", DEFAULT_KEY, PHP_INI_ALL, onUpdatePath)
    PHP_INI_ENTRY("amqp.verify", DEFAULT_VERIFY, PHP_INI_ALL, onUpdateVerify)
    PHP_INI_ENTRY("amqp.default_ca", DEFAULT_DEFAULT_CA, PHP_INI_ALL, NULL)
    PHP_INI_ENTRY("amqp.sasl_method", "0", PHP_INI_ALL, onUpdateSaslMethod)
    STD_PHP_INI_ENTRY(
        "amqp.serialization_depth",
        DEFAULT_SERIALIZATION_DEPTH,
        PHP_INI_ALL,
        OnUpdateLongGEZero,
        serialization_depth,
        zend_amqp_globals,
        amqp_globals
    )
    STD_PHP_INI_ENTRY(
        "amqp.deserialization_depth",
        DEFAULT_SERIALIZATION_DEPTH,
        PHP_INI_ALL,
        OnUpdateLongGEZero,
        deserialization_depth,
        zend_amqp_globals,
        amqp_globals
    )
    STD_PHP_INI_BOOLEAN(
        "amqp.deprecate_aliases",
        "1",
        PHP_INI_ALL,
        OnUpdateBool,
        deprecate_aliases,
        zend_amqp_globals,
        amqp_globals
    )
PHP_INI_END()

ZEND_DECLARE_MODULE_GLOBALS(amqp)

static PHP_GINIT_FUNCTION(amqp) /* {{{ */
{
#if defined(COMPILE_DL_AMQP) && defined(ZTS)
    ZEND_TSRMLS_CACHE_UPDATE();
#endif

    memset(amqp_globals, 0, sizeof(*amqp_globals));

    amqp_globals->error_message = NULL;
    amqp_globals->error_code = 0;
} /* }}} */

/* Global constants superseded by the enums and flag classes */
#define PHP_AMQP_DEPRECATED_CONSTANT (CONST_CS | CONST_PERSISTENT | CONST_DEPRECATED)

static PHP_MINIT_FUNCTION(amqp) /* {{{ */
{
#if defined(COMPILE_DL_AMQP) && defined(ZTS)
    ZEND_TSRMLS_CACHE_UPDATE();
#endif

    zend_class_entry ce;

    /* Set up the connection resource */
    le_amqp_connection_resource = zend_register_list_destructors_ex(
        amqp_connection_resource_dtor,
        NULL,
        PHP_AMQP_CONNECTION_RES_NAME,
        module_number
    );
    le_amqp_connection_resource_persistent = zend_register_list_destructors_ex(
        NULL,
        amqp_connection_resource_dtor_persistent,
        PHP_AMQP_CONNECTION_RES_NAME,
        module_number
    );

    PHP_MINIT(amqp_deprecated_aliases)(INIT_FUNC_ARGS_PASSTHRU);

    /* Exceptions */
    INIT_NS_CLASS_ENTRY(ce, "AMQP\\Exceptions", "Exception", NULL);
    amqp_exception_class_entry = zend_register_internal_class_ex(&ce, zend_ce_exception);
    php_amqp_register_deprecated_alias("AMQPException", amqp_exception_class_entry);

    INIT_NS_CLASS_ENTRY(ce, "AMQP\\Exceptions", "ConnectionException", NULL);
    amqp_connection_exception_class_entry = zend_register_internal_class_ex(&ce, amqp_exception_class_entry);
    php_amqp_register_deprecated_alias("AMQPConnectionException", amqp_connection_exception_class_entry);

    INIT_NS_CLASS_ENTRY(ce, "AMQP\\Exceptions", "ChannelException", NULL);
    amqp_channel_exception_class_entry = zend_register_internal_class_ex(&ce, amqp_exception_class_entry);
    php_amqp_register_deprecated_alias("AMQPChannelException", amqp_channel_exception_class_entry);

    INIT_NS_CLASS_ENTRY(ce, "AMQP\\Exceptions", "QueueException", NULL);
    amqp_queue_exception_class_entry = zend_register_internal_class_ex(&ce, amqp_exception_class_entry);
    php_amqp_register_deprecated_alias("AMQPQueueException", amqp_queue_exception_class_entry);

    INIT_NS_CLASS_ENTRY(ce, "AMQP\\Exceptions", "ExchangeException", NULL);
    amqp_exchange_exception_class_entry = zend_register_internal_class_ex(&ce, amqp_exception_class_entry);
    php_amqp_register_deprecated_alias("AMQPExchangeException", amqp_exchange_exception_class_entry);

    INIT_NS_CLASS_ENTRY(ce, "AMQP\\Exceptions", "ValueException", NULL);
    amqp_value_exception_class_entry = zend_register_internal_class_ex(&ce, amqp_exception_class_entry);
    php_amqp_register_deprecated_alias("AMQPValueException", amqp_value_exception_class_entry);

    PHP_MINIT(amqp_enums)(INIT_FUNC_ARGS_PASSTHRU);
    PHP_MINIT(amqp_flags)(INIT_FUNC_ARGS_PASSTHRU);
    PHP_MINIT(amqp_connection_info)(INIT_FUNC_ARGS_PASSTHRU);
    PHP_MINIT(amqp_connection)(INIT_FUNC_ARGS_PASSTHRU);
    PHP_MINIT(amqp_connection_pool)(INIT_FUNC_ARGS_PASSTHRU);
    PHP_MINIT(amqp_connection_io)(INIT_FUNC_ARGS_PASSTHRU);
    PHP_MINIT(amqp_channel)(INIT_FUNC_ARGS_PASSTHRU);
    PHP_MINIT(amqp_queue)(INIT_FUNC_ARGS_PASSTHRU);
    PHP_MINIT(amqp_exchange)(INIT_FUNC_ARGS_PASSTHRU);
    PHP_MINIT(amqp_basic_properties)(INIT_FUNC_ARGS_PASSTHRU);
    PHP_MINIT(amqp_envelope)(INIT_FUNC_ARGS_PASSTHRU);
    PHP_MINIT(amqp_envelope_exception)(INIT_FUNC_ARGS_PASSTHRU);
    PHP_MINIT(amqp_value)(INIT_FUNC_ARGS_PASSTHRU);
    PHP_MINIT(amqp_timestamp)(INIT_FUNC_ARGS_PASSTHRU);
    PHP_MINIT(amqp_decimal)(INIT_FUNC_ARGS_PASSTHRU);
    PHP_MINIT(amqp_header_table)(INIT_FUNC_ARGS_PASSTHRU);

    REGISTER_INI_ENTRIES();

    REGISTER_STRING_CONSTANT("AMQP_EXTENSION_VERSION", PHP_AMQP_VERSION, CONST_CS | CONST_PERSISTENT);
    REGISTER_LONG_CONSTANT("AMQP_EXTENSION_VERSION_MAJOR", PHP_AMQP_VERSION_MAJOR, CONST_CS | CONST_PERSISTENT);
    REGISTER_LONG_CONSTANT("AMQP_EXTENSION_VERSION_MINOR", PHP_AMQP_VERSION_MINOR, CONST_CS | CONST_PERSISTENT);
    REGISTER_LONG_CONSTANT("AMQP_EXTENSION_VERSION_PATCH", PHP_AMQP_VERSION_PATCH, CONST_CS | CONST_PERSISTENT);
    REGISTER_STRING_CONSTANT("AMQP_EXTENSION_VERSION_EXTRA", PHP_AMQP_VERSION_EXTRA, CONST_CS | CONST_PERSISTENT);
    REGISTER_LONG_CONSTANT("AMQP_EXTENSION_VERSION_ID", PHP_AMQP_VERSION_ID, CONST_CS | CONST_PERSISTENT);

    REGISTER_LONG_CONSTANT("AMQP_NOPARAM", AMQP_NOPARAM, PHP_AMQP_DEPRECATED_CONSTANT);
    REGISTER_LONG_CONSTANT("AMQP_JUST_CONSUME", AMQP_JUST_CONSUME, PHP_AMQP_DEPRECATED_CONSTANT);
    REGISTER_LONG_CONSTANT("AMQP_DURABLE", AMQP_DURABLE, PHP_AMQP_DEPRECATED_CONSTANT);
    REGISTER_LONG_CONSTANT("AMQP_PASSIVE", AMQP_PASSIVE, PHP_AMQP_DEPRECATED_CONSTANT);
    REGISTER_LONG_CONSTANT("AMQP_EXCLUSIVE", AMQP_EXCLUSIVE, PHP_AMQP_DEPRECATED_CONSTANT);
    REGISTER_LONG_CONSTANT("AMQP_AUTODELETE", AMQP_AUTODELETE, PHP_AMQP_DEPRECATED_CONSTANT);
    REGISTER_LONG_CONSTANT("AMQP_INTERNAL", AMQP_INTERNAL, PHP_AMQP_DEPRECATED_CONSTANT);
    REGISTER_LONG_CONSTANT("AMQP_NOLOCAL", AMQP_NOLOCAL, PHP_AMQP_DEPRECATED_CONSTANT);
    REGISTER_LONG_CONSTANT("AMQP_AUTOACK", AMQP_AUTOACK, PHP_AMQP_DEPRECATED_CONSTANT);
    REGISTER_LONG_CONSTANT("AMQP_IFEMPTY", AMQP_IFEMPTY, PHP_AMQP_DEPRECATED_CONSTANT);
    REGISTER_LONG_CONSTANT("AMQP_IFUNUSED", AMQP_IFUNUSED, PHP_AMQP_DEPRECATED_CONSTANT);
    REGISTER_LONG_CONSTANT("AMQP_MANDATORY", AMQP_MANDATORY, PHP_AMQP_DEPRECATED_CONSTANT);
    REGISTER_LONG_CONSTANT("AMQP_IMMEDIATE", AMQP_IMMEDIATE, PHP_AMQP_DEPRECATED_CONSTANT);
    REGISTER_LONG_CONSTANT("AMQP_MULTIPLE", AMQP_MULTIPLE, PHP_AMQP_DEPRECATED_CONSTANT);
    REGISTER_LONG_CONSTANT("AMQP_NOWAIT", AMQP_NOWAIT, PHP_AMQP_DEPRECATED_CONSTANT);
    REGISTER_LONG_CONSTANT("AMQP_REQUEUE", AMQP_REQUEUE, PHP_AMQP_DEPRECATED_CONSTANT);
    REGISTER_LONG_CONSTANT("AMQP_NB_CONSUME", AMQP_NB_CONSUME, PHP_AMQP_DEPRECATED_CONSTANT);

    REGISTER_STRING_CONSTANT("AMQP_EX_TYPE_DIRECT", AMQP_EX_TYPE_DIRECT, PHP_AMQP_DEPRECATED_CONSTANT);
    REGISTER_STRING_CONSTANT("AMQP_EX_TYPE_FANOUT", AMQP_EX_TYPE_FANOUT, PHP_AMQP_DEPRECATED_CONSTANT);
    REGISTER_STRING_CONSTANT("AMQP_EX_TYPE_TOPIC", AMQP_EX_TYPE_TOPIC, PHP_AMQP_DEPRECATED_CONSTANT);
    REGISTER_STRING_CONSTANT("AMQP_EX_TYPE_HEADERS", AMQP_EX_TYPE_HEADERS, PHP_AMQP_DEPRECATED_CONSTANT);

    REGISTER_LONG_CONSTANT("AMQP_OS_SOCKET_TIMEOUT_ERRNO", AMQP_OS_SOCKET_TIMEOUT_ERRNO, CONST_CS | CONST_PERSISTENT);
    REGISTER_LONG_CONSTANT("PHP_AMQP_MAX_CHANNELS", PHP_AMQP_MAX_CHANNELS, CONST_CS | CONST_PERSISTENT);

    REGISTER_LONG_CONSTANT("AMQP_SASL_METHOD_PLAIN", AMQP_SASL_METHOD_PLAIN, PHP_AMQP_DEPRECATED_CONSTANT);
    REGISTER_LONG_CONSTANT("AMQP_SASL_METHOD_EXTERNAL", AMQP_SASL_METHOD_EXTERNAL, PHP_AMQP_DEPRECATED_CONSTANT);

    REGISTER_LONG_CONSTANT("AMQP_DELIVERY_MODE_TRANSIENT", AMQP_DELIVERY_NONPERSISTENT, PHP_AMQP_DEPRECATED_CONSTANT);
    REGISTER_LONG_CONSTANT("AMQP_DELIVERY_MODE_PERSISTENT", AMQP_DELIVERY_PERSISTENT, PHP_AMQP_DEPRECATED_CONSTANT);

    return SUCCESS;
} /* }}} */

static PHP_MSHUTDOWN_FUNCTION(amqp) /* {{{ */
{
    UNREGISTER_INI_ENTRIES();

    PHP_MSHUTDOWN(amqp_deprecated_aliases)(SHUTDOWN_FUNC_ARGS_PASSTHRU);

    return SUCCESS;
} /* }}} */

static PHP_RSHUTDOWN_FUNCTION(amqp) /* {{{ */
{
    if (NULL != PHP_AMQP_G(error_message)) {
        efree(PHP_AMQP_G(error_message));
        PHP_AMQP_G(error_message) = NULL;
    }

    PHP_AMQP_G(error_code) = 0;

    php_amqp_flags_request_shutdown();

    return SUCCESS;
} /* }}} */

static PHP_MINFO_FUNCTION(amqp) /* {{{ */
{
    php_info_print_table_start();
    php_info_print_table_header(2, "Version", PHP_AMQP_VERSION);
    php_info_print_table_header(2, "Compiled", __DATE__ " @ " __TIME__);
    php_info_print_table_header(2, "AMQP protocol version", "0-9-1");
    php_info_print_table_header(2, "librabbitmq version", amqp_version());
    php_info_print_table_header(2, "Default max channels per connection", DEFAULT_CHANNEL_MAX);
    php_info_print_table_header(2, "Default max frame size", DEFAULT_FRAME_MAX);
    php_info_print_table_header(2, "Default heartbeats interval", DEFAULT_HEARTBEAT);
    DISPLAY_INI_ENTRIES();
} /* }}} */

/* {{{ amqp_module_entry
*/
zend_module_entry amqp_module_entry = {
    STANDARD_MODULE_HEADER,
    "amqp",
    amqp_functions,
    PHP_MINIT(amqp),
    PHP_MSHUTDOWN(amqp),
    NULL,
    PHP_RSHUTDOWN(amqp),
    PHP_MINFO(amqp),
    PHP_AMQP_VERSION,
    PHP_MODULE_GLOBALS(amqp),
    PHP_GINIT(amqp),
    NULL,
    NULL,
    STANDARD_MODULE_PROPERTIES_EX
};
/* }}} */

#ifdef COMPILE_DL_AMQP
ZEND_GET_MODULE(amqp)
#endif

int php_amqp_error(
    amqp_rpc_reply_t reply,
    char **message,
    amqp_connection_resource *connection_resource,
    amqp_channel_resource *channel_resource
)
{
    return php_amqp_error_advanced(reply, message, connection_resource, channel_resource, 1);
}

int php_amqp_error_advanced(
    amqp_rpc_reply_t reply,
    char **message,
    amqp_connection_resource *connection_resource,
    amqp_channel_resource *channel_resource,
    int fail_on_errors
)
{
    assert(connection_resource != NULL);

    PHP_AMQP_G(error_code) = 0;
    if (*message != NULL) {
        efree(*message);
    }

    int res = php_amqp_connection_resource_error(
        reply,
        message,
        connection_resource,
        (amqp_channel_t) (channel_resource ? channel_resource->channel_id : 0)
    );

    switch (res) {
        case PHP_AMQP_RESOURCE_RESPONSE_OK:
            break;
        case PHP_AMQP_RESOURCE_RESPONSE_ERROR:
            if (!fail_on_errors) {
                break;
            }
            /* Library or other non-protocol or even protocol related errors may be here. */
            /* In most cases it indicates some underlying hard errors. Fail fast. */
        case PHP_AMQP_RESOURCE_RESPONSE_ERROR_CONNECTION_CLOSED:
            /* Mark connection resource as closed to prevent sending any further requests */
            connection_resource->is_connected = '\0';

            /* Close connection with all its channels */
            php_amqp_disconnect_force(connection_resource);

            break;
        case PHP_AMQP_RESOURCE_RESPONSE_ERROR_CHANNEL_CLOSED:
            /* Mark channel as closed to prevent sending channel.close request */
            assert(channel_resource != NULL);
            if (channel_resource) {
                channel_resource->is_connected = '\0';

                /* Close channel */
                php_amqp_close_channel(channel_resource, 1);
            }
            /* No more error handling necessary, returning. */
            break;
        default:
            spprintf(message, 0, "Unknown server error, method id 0x%08X (not handled by extension)", reply.reply.id);
            break;
    }

    return res;
}

void php_amqp_zend_throw_exception_short(amqp_rpc_reply_t reply, zend_class_entry *exception_ce)
{
    php_amqp_zend_throw_exception(reply, exception_ce, PHP_AMQP_G(error_message), PHP_AMQP_G(error_code));
}

void php_amqp_zend_throw_exception(
    amqp_rpc_reply_t reply,
    zend_class_entry *exception_ce,
    const char *message,
    zend_long code
)
{
    switch (reply.reply_type) {
        case AMQP_RESPONSE_NORMAL:
            break;
        case AMQP_RESPONSE_NONE:
            exception_ce = amqp_exception_class_entry;
            break;
        case AMQP_RESPONSE_LIBRARY_EXCEPTION:
            switch (reply.library_error) {
                case AMQP_STATUS_BROKER_UNSUPPORTED_SASL_METHOD:
                case AMQP_STATUS_CONNECTION_CLOSED:
                case AMQP_STATUS_HOSTNAME_RESOLUTION_FAILED:
                case AMQP_STATUS_SOCKET_ERROR:
                case AMQP_STATUS_SOCKET_CLOSED:
                case AMQP_STATUS_SOCKET_INUSE:
                case AMQP_STATUS_SSL_CONNECTION_FAILED:
                case AMQP_STATUS_SSL_ERROR:
                case AMQP_STATUS_SSL_HOSTNAME_VERIFY_FAILED:
                case AMQP_STATUS_SSL_PEER_VERIFY_FAILED:
#if AMQP_VERSION >= AMQP_VERSION_CODE(0, 11, 0, 1)
                case AMQP_STATUS_SSL_SET_ENGINE_FAILED:
#endif
#if AMQP_VERSION >= AMQP_VERSION_CODE(0, 14, 0, 1)
                case AMQP_STATUS_SSL_UNIMPLEMENTED:
#endif
                case AMQP_STATUS_TCP_ERROR:
                    exception_ce = amqp_connection_exception_class_entry;
                    break;
                default:
                    exception_ce = amqp_exception_class_entry;
            }
            break;
        case AMQP_RESPONSE_SERVER_EXCEPTION:
            switch (reply.reply.id) {
                case AMQP_CONNECTION_CLOSE_METHOD:
                    /* Fatal errors - pass them to connection level */
                    exception_ce = amqp_connection_exception_class_entry;
                    break;
                case AMQP_CHANNEL_CLOSE_METHOD:
                    /* Most channel-level errors occurs due to previously known action and thus their kind can be predicted. */
                    /* exception_ce = amqp_channel_exception_class_entry; */
                    break;
            }
            break;
        /* Default for the above switch should be handled by the below default. */
        default:
            exception_ce = amqp_exception_class_entry;
            break;
    }

    zend_throw_exception(exception_ce, message, code);
}


void php_amqp_maybe_release_buffers_on_channel(
    amqp_connection_resource *connection_resource,
    amqp_channel_resource *channel_resource
)
{
    assert(channel_resource != NULL);
    assert(channel_resource->channel_id > 0);

    if (connection_resource) {
        amqp_maybe_release_buffers_on_channel(connection_resource->connection_state, channel_resource->channel_id);
    }
}
