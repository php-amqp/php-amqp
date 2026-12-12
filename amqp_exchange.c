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
#include "zend_enum.h"

#ifdef PHP_WIN32
    #include <stdint.h>
    #include "win32/signal.h"
#else
    #include <signal.h>
    #include <stdint.h>
    #include <stdio.h>
#endif
#if HAVE_LIBRABBITMQ_NEW_LAYOUT
    #include <rabbitmq-c/amqp.h>
    #include <rabbitmq-c/framing.h>
#else
    #include <amqp.h>
    #include <amqp_framing.h>
#endif

#ifdef PHP_WIN32
    #include "win32/unistd.h"
#else
    #include <unistd.h>
#endif

#include "php_amqp.h"
#include "amqp_deprecated_aliases.h"
#include "amqp_enums.h"
#include "amqp_connection.h"
#include "amqp_channel.h"
#include "amqp_exchange.h"
#include "amqp_flags.h"
#include "amqp_header_table.h"
#include "amqp_type.h"

zend_class_entry *amqp_exchange_class_entry;
zend_class_entry *amqp_exchange_legacy_class_entry;

/* The class declaring the private properties of an exchange, also for subclasses */
static zend_always_inline zend_class_entry *php_amqp_exchange_class(zval *exchange)
{
    return instanceof_function(Z_OBJCE_P(exchange), amqp_exchange_legacy_class_entry) ? amqp_exchange_legacy_class_entry
                                                                                      : amqp_exchange_class_entry;
}
#define this_ce php_amqp_exchange_class(getThis())

/* {{{ proto AMQPExchange::__construct(AMQPChannel channel);
create Exchange   */
static PHP_METHOD(amqp_exchange_class, __construct)
{
    zval rv;

    zval arguments;

    zval *channelObj;
    amqp_channel_resource *channel_resource;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "O", &channelObj, amqp_channel_class_entry) == FAILURE) {
        RETURN_THROWS();
    }

    ZVAL_UNDEF(&arguments);
    array_init(&arguments);
    zend_update_property(this_ce, Z_OBJ_P(getThis()), ZEND_STRL("arguments"), &arguments);
    zval_ptr_dtor(&arguments);

    channel_resource = PHP_AMQP_GET_CHANNEL_RESOURCE(channelObj);
    PHP_AMQP_VERIFY_CHANNEL_RESOURCE(channel_resource, "Could not create exchange.");

    zend_update_property(this_ce, Z_OBJ_P(getThis()), ZEND_STRL("channel"), channelObj);
    zend_update_property(
        this_ce,
        Z_OBJ_P(getThis()),
        ZEND_STRL("connection"),
        PHP_AMQP_READ_OBJ_PROP(amqp_channel_class_entry, channelObj, "connection")
    );
}
/* }}} */


/* {{{ proto AMQPExchange::getName()
Get the exchange name */
static PHP_METHOD(amqp_exchange_class, getName)
{
    zval rv;

    PHP_AMQP_NOPARAMS()

    if (PHP_AMQP_READ_THIS_PROP_STRLEN("name") > 0) {
        PHP_AMQP_RETURN_THIS_PROP("name");
    } else {
        RETURN_NULL();
    }
}
/* }}} */


/* {{{ proto AMQPExchange::setName(string name)
Set the exchange name */
static PHP_METHOD(amqp_exchange_class, setName)
{
    char *name = NULL;
    size_t name_len = 0;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "s!", &name, &name_len) == FAILURE) {
        RETURN_THROWS();
    }

    /* Verify that the name is not null and not an empty string */
    if (name_len > 255) {
        zend_throw_exception(
            amqp_exchange_exception_class_entry,
            "Invalid exchange name given, must be less than 255 characters long.",
            0
        );
        return;
    }

    /* Set the exchange name */
    zend_update_property_stringl(this_ce, Z_OBJ_P(getThis()), ZEND_STRL("name"), name, name_len);
}
/* }}} */


/* {{{ proto AMQP\Exchange::getFlags()
Get the exchange parameters */
static zend_long php_amqp_exchange_flags(INTERNAL_FUNCTION_PARAMETERS)
{
    zval rv;

    zend_long flags = AMQP_NOPARAM;

    if (PHP_AMQP_READ_THIS_PROP_BOOL("passive")) {
        flags |= AMQP_PASSIVE;
    }

    if (PHP_AMQP_READ_THIS_PROP_BOOL("durable")) {
        flags |= AMQP_DURABLE;
    }

    if (PHP_AMQP_READ_THIS_PROP_BOOL("autoDelete")) {
        flags |= AMQP_AUTODELETE;
    }

    if (PHP_AMQP_READ_THIS_PROP_BOOL("internal")) {
        flags |= AMQP_INTERNAL;
    }

    return flags;
}

static PHP_METHOD(amqp_exchange_class, getFlags)
{
    PHP_AMQP_NOPARAMS()

    php_amqp_flags_from_long(return_value, php_amqp_exchange_flags(INTERNAL_FUNCTION_PARAM_PASSTHRU));
}

static PHP_METHOD(amqp_exchange_legacy_class, getFlags)
{
    PHP_AMQP_NOPARAMS()

    RETURN_LONG(php_amqp_exchange_flags(INTERNAL_FUNCTION_PARAM_PASSTHRU));
}
/* }}} */


/* {{{ proto AMQP\Exchange::setFlags(AMQP\Flags\ExchangeFlags flags)
Set the exchange parameters */
static void php_amqp_exchange_set_flags(INTERNAL_FUNCTION_PARAMETERS, zend_long flags)
{
    flags = flags & PHP_AMQP_EXCHANGE_FLAGS;

    zend_update_property_bool(this_ce, Z_OBJ_P(getThis()), ZEND_STRL("passive"), IS_PASSIVE(flags));
    zend_update_property_bool(this_ce, Z_OBJ_P(getThis()), ZEND_STRL("durable"), IS_DURABLE(flags));
    zend_update_property_bool(this_ce, Z_OBJ_P(getThis()), ZEND_STRL("autoDelete"), IS_AUTODELETE(flags));
    zend_update_property_bool(this_ce, Z_OBJ_P(getThis()), ZEND_STRL("internal"), IS_INTERNAL(flags));
}

static PHP_METHOD(amqp_exchange_class, setFlags)
{
    zval *flags = NULL;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "|O", &flags, amqp_exchange_flags_interface) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_exchange_set_flags(
        INTERNAL_FUNCTION_PARAM_PASSTHRU,
        flags ? php_amqp_flags_to_long(Z_OBJ_P(flags)) : AMQP_NOPARAM
    );
}

static PHP_METHOD(amqp_exchange_legacy_class, setFlags)
{
    zend_long flags = AMQP_NOPARAM;
    bool flags_is_null = 1;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "l!", &flags, &flags_is_null) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_exchange_set_flags(INTERNAL_FUNCTION_PARAM_PASSTHRU, flags);
}
/* }}} */


/* {{{ proto AMQPExchange::getType()
Get the exchange type */
static PHP_METHOD(amqp_exchange_class, getType)
{
    zval rv;

    PHP_AMQP_NOPARAMS()

    if (PHP_AMQP_READ_THIS_PROP_STRLEN("type") > 0) {
        PHP_AMQP_RETURN_THIS_PROP("type");
    } else {
        RETURN_NULL();
    }
}
/* }}} */


/* {{{ proto AMQPExchange::setType(AMQP\ExchangeType|string|null type)
Set the exchange type */
static PHP_METHOD(amqp_exchange_class, setType)
{
    zend_object *type_enum = NULL;
    zend_string *type = NULL;

    ZEND_PARSE_PARAMETERS_START(1, 1)
    Z_PARAM_OBJ_OF_CLASS_OR_STR_OR_NULL(type_enum, amqp_exchange_type_class_entry, type)
    ZEND_PARSE_PARAMETERS_END();

    if (type_enum) {
        type = Z_STR_P(zend_enum_fetch_case_value(type_enum));
    }

    if (type) {
        zend_update_property_str(this_ce, Z_OBJ_P(getThis()), ZEND_STRL("type"), type);
    } else {
        zend_update_property_null(this_ce, Z_OBJ_P(getThis()), ZEND_STRL("type"));
    }
}
/* }}} */


/* {{{ proto AMQPExchange::getArgument(string key)
Get the exchange argument referenced by key */
static PHP_METHOD(amqp_exchange_class, getArgument)
{
    zval rv;

    zval *tmp = NULL;

    char *key;
    size_t key_len;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "s", &key, &key_len) == FAILURE) {
        RETURN_THROWS();
    }

    if ((tmp = zend_hash_str_find(PHP_AMQP_READ_THIS_PROP_ARR("arguments"), key, key_len)) == NULL) {
        zend_throw_exception_ex(amqp_exchange_exception_class_entry, 0, "The argument \"%s\" does not exist", key);
        return;
    }

    RETURN_ZVAL(tmp, 1, 0);
}
/* }}} */

/* {{{ proto AMQPExchange::hasArgument(string key) */
static PHP_METHOD(amqp_exchange_class, hasArgument)
{
    zval rv;
    char *key;
    size_t key_len;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "s", &key, &key_len) == FAILURE) {
        RETURN_THROWS();
    }

    RETURN_BOOL(zend_hash_str_find(PHP_AMQP_READ_THIS_PROP_ARR("arguments"), key, key_len) != NULL);
}
/* }}} */

/* {{{ proto AMQPExchange::getArguments
Get the exchange arguments */
static PHP_METHOD(amqp_exchange_class, getArguments)
{
    zval rv;
    PHP_AMQP_NOPARAMS()
    PHP_AMQP_RETURN_THIS_PROP("arguments");
}
/* }}} */


/* {{{ proto AMQPExchange::setArguments(array args)
Overwrite all exchange arguments with given args */
static PHP_METHOD(amqp_exchange_class, setArguments)
{
    zval *zvalArguments;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "a/", &zvalArguments) == FAILURE) {
        RETURN_THROWS();
    }

    zend_update_property(this_ce, Z_OBJ_P(getThis()), ZEND_STRL("arguments"), zvalArguments);
}
/* }}} */


/* {{{ proto AMQPExchange::setArgument(key, value) */
static PHP_METHOD(amqp_exchange_class, setArgument)
{
    zval rv;

    char *key = NULL;
    size_t key_len = 0;
    zval *value = NULL;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "sz", &key, &key_len, &value) == FAILURE) {
        RETURN_THROWS();
    }

    switch (Z_TYPE_P(value)) {
        case IS_NULL:
        case IS_TRUE:
        case IS_FALSE:
        case IS_LONG:
        case IS_DOUBLE:
        case IS_STRING:
            Z_TRY_ADDREF_P(value);
            zend_hash_str_update(PHP_AMQP_READ_THIS_PROP_ARR_SEPARATED("arguments"), key, key_len, value);
            break;
        default:
            zend_throw_exception(
                amqp_exchange_exception_class_entry,
                "The value parameter must be of type NULL, int, double or string.",
                0
            );
            return;
    }
}
/* }}} */


/* {{{ proto AMQPExchange::removeArgument(key) */
static PHP_METHOD(amqp_exchange_class, removeArgument)
{
    zval rv;

    char *key = NULL;
    size_t key_len = 0;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "s", &key, &key_len) == FAILURE) {
        RETURN_THROWS();
    }

    if (zend_hash_str_exists(PHP_AMQP_READ_THIS_PROP_ARR("arguments"), key, key_len)) {
        zend_hash_str_del(PHP_AMQP_READ_THIS_PROP_ARR_SEPARATED("arguments"), key, key_len);
    }
}
/* }}} */

/* {{{ proto AMQPExchange::declareExchange();
declare Exchange
*/
static PHP_METHOD(amqp_exchange_class, declareExchange)
{
    zval rv;

    amqp_channel_resource *channel_resource;
    amqp_table_t *arguments;

    PHP_AMQP_NOPARAMS()

    channel_resource = PHP_AMQP_GET_CHANNEL_RESOURCE(PHP_AMQP_READ_THIS_PROP("channel"));
    PHP_AMQP_VERIFY_CHANNEL_RESOURCE(channel_resource, "Could not declare exchange.");

    /* Check that the exchange has a name */
    if (PHP_AMQP_READ_THIS_PROP_STRLEN("name") < 1) {
        zend_throw_exception(
            amqp_exchange_exception_class_entry,
            "Could not declare exchange. Exchanges must have a name.",
            0
        );
        return;
    }

    /* Check that the exchange has a name */
    if (PHP_AMQP_READ_THIS_PROP_STRLEN("type") < 1) {
        zend_throw_exception(
            amqp_exchange_exception_class_entry,
            "Could not declare exchange. Exchanges must have a type.",
            0
        );
        return;
    }

    arguments = php_amqp_type_convert_zval_to_amqp_table(
        PHP_AMQP_READ_THIS_PROP("arguments"),
        PHP_AMQP_READ_THIS_PROP("channel"),
        channel_resource->generation
    );
    if (!arguments) {
        RETURN_THROWS();
    }

    amqp_exchange_declare(
        channel_resource->connection_resource->connection_state,
        channel_resource->channel_id,
        amqp_cstring_bytes(PHP_AMQP_READ_THIS_PROP_STR("name")),
        amqp_cstring_bytes(PHP_AMQP_READ_THIS_PROP_STR("type")),
        PHP_AMQP_READ_THIS_PROP_BOOL("passive"),
        PHP_AMQP_READ_THIS_PROP_BOOL("durable"),
        PHP_AMQP_READ_THIS_PROP_BOOL("autoDelete"),
        PHP_AMQP_READ_THIS_PROP_BOOL("internal"),
        *arguments
    );

    amqp_rpc_reply_t res = amqp_get_rpc_reply(channel_resource->connection_resource->connection_state);

    php_amqp_type_free_amqp_table(arguments);

    if (PHP_AMQP_MAYBE_ERROR(res, channel_resource, channel_resource->connection_resource)) {
        php_amqp_zend_throw_exception_short(res, amqp_exchange_exception_class_entry);
        return;
    }

    php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
}
/* }}} */


/* {{{ proto AMQPExchange::delete([string name[, long params]]);
delete Exchange
*/
static void php_amqp_exchange_delete(INTERNAL_FUNCTION_PARAMETERS, char *name, size_t name_len, zend_long flags)
{
    zval rv;

    amqp_channel_resource *channel_resource;

    channel_resource = PHP_AMQP_GET_CHANNEL_RESOURCE(PHP_AMQP_READ_THIS_PROP("channel"));
    PHP_AMQP_VERIFY_CHANNEL_RESOURCE(channel_resource, "Could not delete exchange.");

    amqp_exchange_delete(
        channel_resource->connection_resource->connection_state,
        channel_resource->channel_id,
        amqp_cstring_bytes(
            name_len                                 ? name
            : PHP_AMQP_READ_THIS_PROP_STRLEN("name") ? PHP_AMQP_READ_THIS_PROP_STR("name")
                                                     : ""
        ),
        (AMQP_IFUNUSED & flags) ? 1 : 0
    );

    amqp_rpc_reply_t res = amqp_get_rpc_reply(channel_resource->connection_resource->connection_state);

    if (PHP_AMQP_MAYBE_ERROR(res, channel_resource, channel_resource->connection_resource)) {
        php_amqp_zend_throw_exception_short(res, amqp_exchange_exception_class_entry);
        php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
        return;
    }

    php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
}

static PHP_METHOD(amqp_exchange_class, delete)
{
    char *name = NULL;
    size_t name_len = 0;
    zval *flags = NULL;

    if (zend_parse_parameters(
            ZEND_NUM_ARGS(),
            "|s!O",
            &name,
            &name_len,
            &flags,
            amqp_exchange_delete_flags_interface
        ) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_exchange_delete(
        INTERNAL_FUNCTION_PARAM_PASSTHRU,
        name,
        name_len,
        flags ? php_amqp_flags_to_long(Z_OBJ_P(flags)) : AMQP_NOPARAM
    );
}

static PHP_METHOD(amqp_exchange_legacy_class, delete)
{
    char *name = NULL;
    size_t name_len = 0;
    zend_long flags = AMQP_NOPARAM;
    bool flags_is_null = 1;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "|s!l!", &name, &name_len, &flags, &flags_is_null) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_exchange_delete(INTERNAL_FUNCTION_PARAM_PASSTHRU, name, name_len, flags);
}
/* }}} */


/* {{{ proto AMQPExchange::publish(string msg, [string key, [int flags, [array headers]]]);
publish into Exchange
*/
static void php_amqp_exchange_publish(
    INTERNAL_FUNCTION_PARAMETERS,
    char *msg,
    size_t msg_len,
    char *key_name,
    size_t key_len,
    zend_long flags,
    zval *ini_arr
)
{
    zval rv;

    zval *tmp = NULL;

    amqp_channel_resource *channel_resource;

    amqp_basic_properties_t props;

    channel_resource = PHP_AMQP_GET_CHANNEL_RESOURCE(PHP_AMQP_READ_THIS_PROP("channel"));
    PHP_AMQP_VERIFY_CHANNEL_RESOURCE(channel_resource, "Could not publish to exchange.");
    uint64_t generation = channel_resource->generation;

    /* By default (and for BC) content type is text/plain (may be skipped at all, then set props._flags to 0) */
    props.content_type = amqp_cstring_bytes("text/plain");
    props._flags = AMQP_BASIC_CONTENT_TYPE_FLAG;

    props.headers.entries = 0;

    {
        if (ini_arr && (tmp = zend_hash_str_find(HASH_OF(ini_arr), ZEND_STRL("content_type"))) != NULL) {
            SEPARATE_ZVAL(tmp);
            convert_to_string(tmp);
            if (EG(exception)) {
                RETURN_THROWS();
            }

            if (Z_STRLEN_P(tmp) > 0) {
                props.content_type = amqp_cstring_bytes(Z_STRVAL_P(tmp));
                props._flags |= AMQP_BASIC_CONTENT_TYPE_FLAG;
            }
        }

        if (ini_arr && (tmp = zend_hash_str_find(HASH_OF(ini_arr), ZEND_STRL("content_encoding"))) != NULL) {
            SEPARATE_ZVAL(tmp);
            convert_to_string(tmp);
            if (EG(exception)) {
                RETURN_THROWS();
            }

            if (Z_STRLEN_P(tmp) > 0) {
                props.content_encoding = amqp_cstring_bytes(Z_STRVAL_P(tmp));
                props._flags |= AMQP_BASIC_CONTENT_ENCODING_FLAG;
            }
        }

        if (ini_arr && (tmp = zend_hash_str_find(HASH_OF(ini_arr), ZEND_STRL("message_id"))) != NULL) {
            SEPARATE_ZVAL(tmp);
            convert_to_string(tmp);
            if (EG(exception)) {
                RETURN_THROWS();
            }

            if (Z_STRLEN_P(tmp) > 0) {
                props.message_id = amqp_cstring_bytes(Z_STRVAL_P(tmp));
                props._flags |= AMQP_BASIC_MESSAGE_ID_FLAG;
            }
        }

        if (ini_arr && (tmp = zend_hash_str_find(HASH_OF(ini_arr), ZEND_STRL("user_id"))) != NULL) {
            SEPARATE_ZVAL(tmp);
            convert_to_string(tmp);
            if (EG(exception)) {
                RETURN_THROWS();
            }

            if (Z_STRLEN_P(tmp) > 0) {
                props.user_id = amqp_cstring_bytes(Z_STRVAL_P(tmp));
                props._flags |= AMQP_BASIC_USER_ID_FLAG;
            }
        }

        if (ini_arr && (tmp = zend_hash_str_find(HASH_OF(ini_arr), ZEND_STRL("app_id"))) != NULL) {
            SEPARATE_ZVAL(tmp);
            convert_to_string(tmp);
            if (EG(exception)) {
                RETURN_THROWS();
            }

            if (Z_STRLEN_P(tmp) > 0) {
                props.app_id = amqp_cstring_bytes(Z_STRVAL_P(tmp));
                props._flags |= AMQP_BASIC_APP_ID_FLAG;
            }
        }

        if (ini_arr && (tmp = zend_hash_str_find(HASH_OF(ini_arr), ZEND_STRL("delivery_mode"))) != NULL) {
            zend_long delivery_mode;

            ZVAL_DEREF(tmp);
            if (!php_amqp_enum_or_long(amqp_delivery_mode_class_entry, tmp, &delivery_mode)) {
                SEPARATE_ZVAL(tmp);
                convert_to_long(tmp);
                if (EG(exception)) {
                    RETURN_THROWS();
                }
                delivery_mode = Z_LVAL_P(tmp);
            }

            props.delivery_mode = (uint8_t) delivery_mode;
            props._flags |= AMQP_BASIC_DELIVERY_MODE_FLAG;
        }

        if (ini_arr && (tmp = zend_hash_str_find(HASH_OF(ini_arr), ZEND_STRL("priority"))) != NULL) {
            SEPARATE_ZVAL(tmp);
            convert_to_long(tmp);
            if (EG(exception)) {
                RETURN_THROWS();
            }

            props.priority = (uint8_t) Z_LVAL_P(tmp);
            props._flags |= AMQP_BASIC_PRIORITY_FLAG;
        }

        if (ini_arr && (tmp = zend_hash_str_find(HASH_OF(ini_arr), ZEND_STRL("timestamp"))) != NULL) {
            SEPARATE_ZVAL(tmp);
            convert_to_long(tmp);
            if (EG(exception)) {
                RETURN_THROWS();
            }

            props.timestamp = (uint64_t) Z_LVAL_P(tmp);
            props._flags |= AMQP_BASIC_TIMESTAMP_FLAG;
        }

        if (ini_arr && (tmp = zend_hash_str_find(HASH_OF(ini_arr), ZEND_STRL("expiration"))) != NULL) {
            SEPARATE_ZVAL(tmp);
            convert_to_string(tmp);
            if (EG(exception)) {
                RETURN_THROWS();
            }

            if (Z_STRLEN_P(tmp) > 0) {
                props.expiration = amqp_cstring_bytes(Z_STRVAL_P(tmp));
                props._flags |= AMQP_BASIC_EXPIRATION_FLAG;
            }
        }

        if (ini_arr && (tmp = zend_hash_str_find(HASH_OF(ini_arr), ZEND_STRL("type"))) != NULL) {
            SEPARATE_ZVAL(tmp);
            convert_to_string(tmp);
            if (EG(exception)) {
                RETURN_THROWS();
            }

            if (Z_STRLEN_P(tmp) > 0) {
                props.type = amqp_cstring_bytes(Z_STRVAL_P(tmp));
                props._flags |= AMQP_BASIC_TYPE_FLAG;
            }
        }

        if (ini_arr && (tmp = zend_hash_str_find(HASH_OF(ini_arr), ZEND_STRL("reply_to"))) != NULL) {
            SEPARATE_ZVAL(tmp);
            convert_to_string(tmp);
            if (EG(exception)) {
                RETURN_THROWS();
            }

            if (Z_STRLEN_P(tmp) > 0) {
                props.reply_to = amqp_cstring_bytes(Z_STRVAL_P(tmp));
                props._flags |= AMQP_BASIC_REPLY_TO_FLAG;
            }
        }
        if (ini_arr && (tmp = zend_hash_str_find(HASH_OF(ini_arr), ZEND_STRL("correlation_id"))) != NULL) {
            SEPARATE_ZVAL(tmp);
            convert_to_string(tmp);
            if (EG(exception)) {
                RETURN_THROWS();
            }

            if (Z_STRLEN_P(tmp) > 0) {
                props.correlation_id = amqp_cstring_bytes(Z_STRVAL_P(tmp));
                props._flags |= AMQP_BASIC_CORRELATION_ID_FLAG;
            }
        }
    }

    channel_resource = PHP_AMQP_GET_CHANNEL_RESOURCE(PHP_AMQP_READ_THIS_PROP("channel"));
    PHP_AMQP_VERIFY_CHANNEL_RESOURCE(channel_resource, "Could not publish to exchange.");
    if (channel_resource->generation != generation) {
        zend_throw_exception(amqp_channel_exception_class_entry, "Channel changed during property conversion.", 0);
        RETURN_THROWS();
    }

    amqp_table_t *headers = NULL;

    if (ini_arr && (tmp = zend_hash_str_find(HASH_OF(ini_arr), ZEND_STRL("headers"))) != NULL) {
        zval *header_table = tmp;
        ZVAL_DEREF(header_table);

        /* An AMQP\Values\HeaderTable keeps the field types, e.g. of headers received with a message */
        if (Z_TYPE_P(header_table) == IS_OBJECT && Z_OBJCE_P(header_table) == amqp_header_table_class_entry) {
            tmp = header_table;
        } else {
            SEPARATE_ZVAL(tmp);
            convert_to_array(tmp);
            if (EG(exception)) {
                RETURN_THROWS();
            }
        }

        headers = php_amqp_type_convert_zval_to_amqp_table(tmp, PHP_AMQP_READ_THIS_PROP("channel"), generation);
        if (!headers) {
            RETURN_THROWS();
        }

        props._flags |= AMQP_BASIC_HEADERS_FLAG;
        props.headers = *headers;
    }

#if !defined(PHP_WIN32) && !defined(SO_NOSIGPIPE)
    php_amqp_sigpipe_guard guard;
    php_amqp_block_sigpipe(&guard);
#endif

    zval *exchange_name = PHP_AMQP_READ_THIS_PROP("name");

    int status;

    /* NOTE: basic.publish is asynchronous and thus will not indicate failure if something goes wrong on the broker.
     * Writing to a socket the broker already closed (e.g. after missed heartbeats) succeeds as well, which would
     * silently lose the message, so check for that first */
    if (php_amqp_connection_resource_peer_closed(channel_resource->connection_resource)) {
        status = AMQP_STATUS_CONNECTION_CLOSED;
    } else {
        status = amqp_basic_publish(
            channel_resource->connection_resource->connection_state,
            channel_resource->channel_id,
            (Z_TYPE_P(exchange_name) == IS_STRING && Z_STRLEN_P(exchange_name) > 0
                 ? amqp_cstring_bytes(Z_STRVAL_P(exchange_name))
                 : amqp_empty_bytes),                           /* exchange */
            php_amqp_type_char_to_amqp_long(key_name, key_len), /* routing key */
            (AMQP_MANDATORY & flags) ? 1 : 0,                   /* mandatory */
            (AMQP_IMMEDIATE & flags) ? 1 : 0,                   /* immediate */
            &props,
            php_amqp_type_char_to_amqp_long(msg, msg_len) /* message body */
        );
    }

    if (headers) {
        php_amqp_type_free_amqp_table(headers);
    }

#if !defined(PHP_WIN32) && !defined(SO_NOSIGPIPE)
    php_amqp_restore_sigpipe(&guard, status != AMQP_STATUS_OK);
#endif

    if (status != AMQP_STATUS_OK) {
        /* Emulate library error */
        amqp_rpc_reply_t res;
        res.reply_type = AMQP_RESPONSE_LIBRARY_EXCEPTION;
        res.library_error = status;

        php_amqp_error(res, &PHP_AMQP_G(error_message), channel_resource->connection_resource, channel_resource);

        php_amqp_zend_throw_exception(
            res,
            amqp_exchange_exception_class_entry,
            PHP_AMQP_G(error_message),
            PHP_AMQP_G(error_code)
        );
        php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
        return;
    }
}

static PHP_METHOD(amqp_exchange_class, publish)
{
    char *msg = NULL;
    size_t msg_len = 0;
    char *key_name = NULL;
    size_t key_len = 0;
    zval *flags = NULL;
    zval *ini_arr = NULL;

    if (zend_parse_parameters(
            ZEND_NUM_ARGS(),
            "s|s!Oa/",
            &msg,
            &msg_len,
            &key_name,
            &key_len,
            &flags,
            amqp_publish_flags_interface,
            &ini_arr
        ) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_exchange_publish(
        INTERNAL_FUNCTION_PARAM_PASSTHRU,
        msg,
        msg_len,
        key_name,
        key_len,
        flags ? php_amqp_flags_to_long(Z_OBJ_P(flags)) : AMQP_NOPARAM,
        ini_arr
    );
}

static PHP_METHOD(amqp_exchange_legacy_class, publish)
{
    char *msg = NULL;
    size_t msg_len = 0;
    char *key_name = NULL;
    size_t key_len = 0;
    zend_long flags = AMQP_NOPARAM;
    bool flags_is_null = 1;
    zval *ini_arr = NULL;

    if (zend_parse_parameters(
            ZEND_NUM_ARGS(),
            "s|s!l!a/",
            &msg,
            &msg_len,
            &key_name,
            &key_len,
            &flags,
            &flags_is_null,
            &ini_arr
        ) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_exchange_publish(INTERNAL_FUNCTION_PARAM_PASSTHRU, msg, msg_len, key_name, key_len, flags, ini_arr);
}
/* }}} */


/* {{{ proto int exchange::bind(string srcExchangeName[, string routingKey, array arguments]);
bind exchange to exchange by routing key
*/
static PHP_METHOD(amqp_exchange_class, bind)
{
    zval rv;

    zval *zvalArguments = NULL;

    amqp_channel_resource *channel_resource;

    char *src_name;
    size_t src_name_len = 0;
    char *keyname = NULL;
    size_t keyname_len = 0;

    amqp_table_t *arguments = NULL;

    if (zend_parse_parameters(
            ZEND_NUM_ARGS(),
            "s|s!a",
            &src_name,
            &src_name_len,
            &keyname,
            &keyname_len,
            &zvalArguments
        ) == FAILURE) {
        RETURN_THROWS();
    }

    channel_resource = PHP_AMQP_GET_CHANNEL_RESOURCE(PHP_AMQP_READ_THIS_PROP("channel"));
    PHP_AMQP_VERIFY_CHANNEL_RESOURCE(channel_resource, "Could not bind to exchange.");

    if (zvalArguments) {
        arguments = php_amqp_type_convert_zval_to_amqp_table(
            zvalArguments,
            PHP_AMQP_READ_THIS_PROP("channel"),
            channel_resource->generation
        );
        if (!arguments) {
            RETURN_THROWS();
        }
    }

    amqp_exchange_bind(
        channel_resource->connection_resource->connection_state,
        channel_resource->channel_id,
        amqp_cstring_bytes(PHP_AMQP_READ_THIS_PROP_STRLEN("name") ? PHP_AMQP_READ_THIS_PROP_STR("name") : ""),
        (src_name_len > 0 ? amqp_cstring_bytes(src_name) : amqp_empty_bytes),
        (keyname != NULL && keyname_len > 0 ? amqp_cstring_bytes(keyname) : amqp_empty_bytes),
        (arguments ? *arguments : amqp_empty_table)
    );

    if (arguments) {
        php_amqp_type_free_amqp_table(arguments);
    }

    amqp_rpc_reply_t res = amqp_get_rpc_reply(channel_resource->connection_resource->connection_state);

    if (PHP_AMQP_MAYBE_ERROR(res, channel_resource, channel_resource->connection_resource)) {
        php_amqp_zend_throw_exception_short(res, amqp_exchange_exception_class_entry);
        php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
        return;
    }

    php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
}
/* }}} */

/* {{{ proto int exchange::unbind(string srcExchangeName[, string routingKey, array arguments]);
remove exchange to exchange binding by routing key
*/
static PHP_METHOD(amqp_exchange_class, unbind)
{
    zval rv;

    zval *zvalArguments = NULL;

    amqp_channel_resource *channel_resource;

    char *src_name;
    size_t src_name_len = 0;
    char *keyname = NULL;
    size_t keyname_len = 0;

    amqp_table_t *arguments = NULL;

    if (zend_parse_parameters(
            ZEND_NUM_ARGS(),
            "s|s!a",
            &src_name,
            &src_name_len,
            &keyname,
            &keyname_len,
            &zvalArguments
        ) == FAILURE) {
        RETURN_THROWS();
    }

    channel_resource = PHP_AMQP_GET_CHANNEL_RESOURCE(PHP_AMQP_READ_THIS_PROP("channel"));
    PHP_AMQP_VERIFY_CHANNEL_RESOURCE(channel_resource, "Could not unbind from exchange.");

    if (zvalArguments) {
        arguments = php_amqp_type_convert_zval_to_amqp_table(
            zvalArguments,
            PHP_AMQP_READ_THIS_PROP("channel"),
            channel_resource->generation
        );
        if (!arguments) {
            RETURN_THROWS();
        }
    }

    amqp_exchange_unbind(
        channel_resource->connection_resource->connection_state,
        channel_resource->channel_id,
        amqp_cstring_bytes(PHP_AMQP_READ_THIS_PROP_STRLEN("name") ? PHP_AMQP_READ_THIS_PROP_STR("name") : ""),
        (src_name_len > 0 ? amqp_cstring_bytes(src_name) : amqp_empty_bytes),
        (keyname != NULL && keyname_len > 0 ? amqp_cstring_bytes(keyname) : amqp_empty_bytes),
        (arguments ? *arguments : amqp_empty_table)
    );

    if (arguments) {
        php_amqp_type_free_amqp_table(arguments);
    }

    amqp_rpc_reply_t res = amqp_get_rpc_reply(channel_resource->connection_resource->connection_state);

    if (PHP_AMQP_MAYBE_ERROR(res, channel_resource, channel_resource->connection_resource)) {
        php_amqp_zend_throw_exception_short(res, amqp_exchange_exception_class_entry);
        php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
        return;
    }

    php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
}
/* }}} */

/* {{{ proto AMQPExchange::getChannel()
Get the AMQPChannel object in use */
static PHP_METHOD(amqp_exchange_class, getChannel)
{
    zval rv;
    PHP_AMQP_NOPARAMS()
    PHP_AMQP_RETURN_THIS_PROP("channel");
}
/* }}} */

/* {{{ proto AMQPExchange::getConnection()
Get the AMQPConnection object in use */
static PHP_METHOD(amqp_exchange_class, getConnection)
{
    zval rv;
    PHP_AMQP_NOPARAMS()
    PHP_AMQP_RETURN_THIS_PROP("connection");
}
/* }}} */

/* amqp_exchange ARG_INFO definition */
ZEND_BEGIN_ARG_INFO_EX(arginfo_amqp_exchange_class__construct, ZEND_SEND_BY_VAL, ZEND_RETURN_VALUE, 1)
    ZEND_ARG_OBJ_INFO(0, channel, AMQP\\Channel, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_exchange_class_getName, ZEND_SEND_BY_VAL, 0, IS_STRING, 1)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_exchange_class_setName, ZEND_SEND_BY_VAL, 1, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, exchangeName, IS_STRING, 1)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(
    arginfo_amqp_exchange_class_getFlags,
    ZEND_SEND_BY_VAL,
    0,
    AMQP\\Flags\\ExchangeFlags,
    0
)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_exchange_legacy_class_getFlags, ZEND_SEND_BY_VAL, 0, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_exchange_class_setFlags, ZEND_SEND_BY_VAL, 0, IS_VOID, 0)
    ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, flags, AMQP\\Flags\\ExchangeFlags, 0, "AMQP\\Flags\\None::Flag")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_exchange_legacy_class_setFlags, ZEND_SEND_BY_VAL, 1, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, flags, IS_LONG, 1)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_exchange_class_getType, ZEND_SEND_BY_VAL, 0, IS_STRING, 1)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_exchange_class_setType, ZEND_SEND_BY_VAL, 1, IS_VOID, 0)
    ZEND_ARG_OBJ_TYPE_MASK(0, exchangeType, AMQP\\ExchangeType, MAY_BE_STRING | MAY_BE_NULL, NULL)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_INFO_EX(arginfo_amqp_exchange_class_getArgument, ZEND_SEND_BY_VAL, ZEND_RETURN_VALUE, 1)
    ZEND_ARG_TYPE_INFO(0, argumentName, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_exchange_class_hasArgument, ZEND_SEND_BY_VAL, 1, _IS_BOOL, 0)
    ZEND_ARG_TYPE_INFO(0, argumentName, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_exchange_class_getArguments, ZEND_SEND_BY_VAL, 0, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_exchange_class_setArgument, ZEND_SEND_BY_VAL, 2, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, argumentName, IS_STRING, 0)
    ZEND_ARG_INFO(0, argumentValue)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_exchange_class_removeArgument, ZEND_SEND_BY_VAL, 1, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, argumentName, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_exchange_class_setArguments, ZEND_SEND_BY_VAL, 1, IS_VOID, 0)
    ZEND_ARG_ARRAY_INFO(0, arguments, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_exchange_class_declareExchange, ZEND_SEND_BY_VAL, 0, IS_VOID, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_exchange_class_bind, ZEND_RETURN_VALUE, 1, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, exchangeName, IS_STRING, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, routingKey, IS_STRING, 1, "null")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, arguments, IS_ARRAY, 0, "[]")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_exchange_class_unbind, ZEND_RETURN_VALUE, 1, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, exchangeName, IS_STRING, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, routingKey, IS_STRING, 1, "null")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, arguments, IS_ARRAY, 0, "[]")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_exchange_class_delete, ZEND_RETURN_VALUE, 0, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, exchangeName, IS_STRING, 1, "null")
    ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, flags, AMQP\\Flags\\ExchangeDeleteFlags, 0, "AMQP\\Flags\\None::Flag")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_exchange_legacy_class_delete, ZEND_RETURN_VALUE, 0, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, exchangeName, IS_STRING, 1, "null")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, flags, IS_LONG, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_exchange_class_publish, ZEND_RETURN_VALUE, 1, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, message, IS_STRING, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, routingKey, IS_STRING, 1, "null")
    ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, flags, AMQP\\Flags\\PublishFlags, 0, "AMQP\\Flags\\None::Flag")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, headers, IS_ARRAY, 0, "[]")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_exchange_legacy_class_publish, ZEND_RETURN_VALUE, 1, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, message, IS_STRING, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, routingKey, IS_STRING, 1, "null")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, flags, IS_LONG, 1, "null")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, headers, IS_ARRAY, 0, "[]")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO(arginfo_amqp_exchange_class_getChannel, AMQP\\Channel, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_TYPE_MASK_EX(arginfo_amqp_exchange_class_getConnection, 0, 0, AMQPConnection|AMQP\\Connection, 0)
ZEND_END_ARG_INFO
()

    zend_function_entry amqp_exchange_class_functions[] = {
    PHP_ME(amqp_exchange_class, __construct,	arginfo_amqp_exchange_class__construct, 	ZEND_ACC_PUBLIC)

    PHP_ME(amqp_exchange_class, getName,		arginfo_amqp_exchange_class_getName,		ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_class, setName,		arginfo_amqp_exchange_class_setName,		ZEND_ACC_PUBLIC)

    PHP_ME(amqp_exchange_class, getFlags,		arginfo_amqp_exchange_class_getFlags,		ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_class, setFlags,		arginfo_amqp_exchange_class_setFlags,		ZEND_ACC_PUBLIC)

    PHP_ME(amqp_exchange_class, getType,		arginfo_amqp_exchange_class_getType,		ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_class, setType,		arginfo_amqp_exchange_class_setType,		ZEND_ACC_PUBLIC)

    PHP_ME(amqp_exchange_class, getArgument,	arginfo_amqp_exchange_class_getArgument,	ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_class, getArguments,	arginfo_amqp_exchange_class_getArguments,	ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_class, setArgument,	arginfo_amqp_exchange_class_setArgument,	ZEND_ACC_PUBLIC)
	PHP_ME(amqp_exchange_class, removeArgument,	arginfo_amqp_exchange_class_removeArgument,	ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_class, setArguments,	arginfo_amqp_exchange_class_setArguments,	ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_class, hasArgument,	arginfo_amqp_exchange_class_hasArgument,	ZEND_ACC_PUBLIC)

    PHP_ME(amqp_exchange_class, declareExchange, arginfo_amqp_exchange_class_declareExchange, ZEND_ACC_PUBLIC)
    PHP_MALIAS(amqp_exchange_class, declare, declareExchange, arginfo_amqp_exchange_class_declareExchange, ZEND_ACC_PUBLIC)

    PHP_ME(amqp_exchange_class, bind,			arginfo_amqp_exchange_class_bind,			ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_class, unbind,			arginfo_amqp_exchange_class_unbind,			ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_class, delete,			arginfo_amqp_exchange_class_delete,			ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_class, publish,		arginfo_amqp_exchange_class_publish,		ZEND_ACC_PUBLIC)

    PHP_ME(amqp_exchange_class, getChannel,		arginfo_amqp_exchange_class_getChannel,		ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_class, getConnection,	arginfo_amqp_exchange_class_getConnection,	ZEND_ACC_PUBLIC)

        {NULL, NULL, NULL}
};

zend_function_entry amqp_exchange_legacy_class_functions[] = {
    PHP_ME(amqp_exchange_class, __construct,	arginfo_amqp_exchange_class__construct, 	ZEND_ACC_PUBLIC)

    PHP_ME(amqp_exchange_class, getName,		arginfo_amqp_exchange_class_getName,		ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_class, setName,		arginfo_amqp_exchange_class_setName,		ZEND_ACC_PUBLIC)

    PHP_ME(amqp_exchange_legacy_class, getFlags,		arginfo_amqp_exchange_legacy_class_getFlags,		ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_legacy_class, setFlags,		arginfo_amqp_exchange_legacy_class_setFlags,		ZEND_ACC_PUBLIC)

    PHP_ME(amqp_exchange_class, getType,		arginfo_amqp_exchange_class_getType,		ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_class, setType,		arginfo_amqp_exchange_class_setType,		ZEND_ACC_PUBLIC)

    PHP_ME(amqp_exchange_class, getArgument,	arginfo_amqp_exchange_class_getArgument,	ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_class, getArguments,	arginfo_amqp_exchange_class_getArguments,	ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_class, setArgument,	arginfo_amqp_exchange_class_setArgument,	ZEND_ACC_PUBLIC)
	PHP_ME(amqp_exchange_class, removeArgument,	arginfo_amqp_exchange_class_removeArgument,	ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_class, setArguments,	arginfo_amqp_exchange_class_setArguments,	ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_class, hasArgument,	arginfo_amqp_exchange_class_hasArgument,	ZEND_ACC_PUBLIC)

    PHP_ME(amqp_exchange_class, declareExchange, arginfo_amqp_exchange_class_declareExchange, ZEND_ACC_PUBLIC)
    PHP_MALIAS(amqp_exchange_class, declare, declareExchange, arginfo_amqp_exchange_class_declareExchange, ZEND_ACC_PUBLIC)

    PHP_ME(amqp_exchange_class, bind,			arginfo_amqp_exchange_class_bind,			ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_class, unbind,			arginfo_amqp_exchange_class_unbind,			ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_legacy_class, delete,			arginfo_amqp_exchange_legacy_class_delete,			ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_legacy_class, publish,		arginfo_amqp_exchange_legacy_class_publish,		ZEND_ACC_PUBLIC)

    PHP_ME(amqp_exchange_class, getChannel,		arginfo_amqp_exchange_class_getChannel,		ZEND_ACC_PUBLIC)
    PHP_ME(amqp_exchange_class, getConnection,	arginfo_amqp_exchange_class_getConnection,	ZEND_ACC_PUBLIC)

    {NULL, NULL, NULL}
};

static void php_amqp_exchange_declare_properties(zend_class_entry *ce)
{
    PHP_AMQP_DECLARE_TYPED_PROPERTY_CONNECTION(ce);
    PHP_AMQP_DECLARE_TYPED_PROPERTY_OBJ(ce, "channel", ZEND_ACC_PRIVATE, "AMQP\\Channel", 0);
    PHP_AMQP_DECLARE_TYPED_PROPERTY(ce, "name", ZEND_ACC_PRIVATE, IS_STRING, 1);
    PHP_AMQP_DECLARE_TYPED_PROPERTY(ce, "type", ZEND_ACC_PRIVATE, IS_STRING, 1);
    PHP_AMQP_DECLARE_TYPED_PROPERTY_WITH_DEFAULT(ce, "passive", ZEND_ACC_PRIVATE, _IS_BOOL, 0, ZVAL_FALSE);
    PHP_AMQP_DECLARE_TYPED_PROPERTY_WITH_DEFAULT(ce, "durable", ZEND_ACC_PRIVATE, _IS_BOOL, 0, ZVAL_FALSE);
    PHP_AMQP_DECLARE_TYPED_PROPERTY_WITH_DEFAULT(ce, "autoDelete", ZEND_ACC_PRIVATE, _IS_BOOL, 0, ZVAL_FALSE);
    PHP_AMQP_DECLARE_TYPED_PROPERTY_WITH_DEFAULT(ce, "internal", ZEND_ACC_PRIVATE, _IS_BOOL, 0, ZVAL_FALSE);
    PHP_AMQP_DECLARE_TYPED_PROPERTY_WITH_DEFAULT(ce, "arguments", ZEND_ACC_PRIVATE, IS_ARRAY, 0, ZVAL_EMPTY_ARRAY);
}

PHP_MINIT_FUNCTION(amqp_exchange)
{
    zend_class_entry ce;

    INIT_NS_CLASS_ENTRY(ce, "AMQP", "Exchange", amqp_exchange_class_functions);
    amqp_exchange_class_entry = zend_register_internal_class(&ce);
    php_amqp_exchange_declare_properties(amqp_exchange_class_entry);

    /* The pre-namespace class keeps the int flags API */
    INIT_CLASS_ENTRY(ce, "AMQPExchange", amqp_exchange_legacy_class_functions);
    amqp_exchange_legacy_class_entry = zend_register_internal_class(&ce);
    php_amqp_exchange_declare_properties(amqp_exchange_legacy_class_entry);
    php_amqp_register_deprecated_class("AMQPExchange", amqp_exchange_class_entry);

    return SUCCESS;
}
