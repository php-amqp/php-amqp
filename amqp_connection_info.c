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
#include "zend_attributes.h"
#include "zend_enum.h"
#include "zend_exceptions.h"
#include "zend_smart_str.h"
#include "ext/standard/url.h"

#if HAVE_LIBRABBITMQ_NEW_LAYOUT
    #include <rabbitmq-c/amqp.h>
#else
    #include <amqp.h>
#endif

#include "php_amqp.h"
#include "amqp_enums.h"
#include "amqp_connection_info.h"

zend_class_entry *amqp_connection_info_class_entry;
#define this_ce amqp_connection_info_class_entry

typedef enum {
    PHP_AMQP_INFO_TYPE_STRING,
    PHP_AMQP_INFO_TYPE_NULLABLE_STRING,
    PHP_AMQP_INFO_TYPE_LONG,
    PHP_AMQP_INFO_TYPE_DOUBLE,
    PHP_AMQP_INFO_TYPE_BOOL,
    PHP_AMQP_INFO_TYPE_SASL_METHOD,
} php_amqp_connection_info_type;

typedef struct {
    const char *name;
    php_amqp_connection_info_type type;
} php_amqp_connection_info_field_spec;

static const php_amqp_connection_info_field_spec php_amqp_connection_info_fields[PHP_AMQP_INFO_FIELD_COUNT] = {
    [PHP_AMQP_INFO_HOST] = {"host",                     PHP_AMQP_INFO_TYPE_STRING         },
    [PHP_AMQP_INFO_PORT] = {"port",                     PHP_AMQP_INFO_TYPE_LONG           },
    [PHP_AMQP_INFO_VHOST] = {"vhost",                    PHP_AMQP_INFO_TYPE_STRING         },
    [PHP_AMQP_INFO_LOGIN] = {"login",                    PHP_AMQP_INFO_TYPE_STRING         },
    [PHP_AMQP_INFO_PASSWORD] = {"password",                 PHP_AMQP_INFO_TYPE_STRING         },
    [PHP_AMQP_INFO_CONNECT_TIMEOUT] = {"connectTimeout",           PHP_AMQP_INFO_TYPE_DOUBLE         },
    [PHP_AMQP_INFO_READ_TIMEOUT] = {"readTimeout",              PHP_AMQP_INFO_TYPE_DOUBLE         },
    [PHP_AMQP_INFO_WRITE_TIMEOUT] = {"writeTimeout",             PHP_AMQP_INFO_TYPE_DOUBLE         },
    [PHP_AMQP_INFO_RPC_TIMEOUT] = {"rpcTimeout",               PHP_AMQP_INFO_TYPE_DOUBLE         },
    [PHP_AMQP_INFO_HEARTBEAT_INTERVAL] = {"heartbeatInterval",        PHP_AMQP_INFO_TYPE_LONG           },
    [PHP_AMQP_INFO_MAXIMUM_FRAME_SIZE] = {"maximumFrameSize",         PHP_AMQP_INFO_TYPE_LONG           },
    [PHP_AMQP_INFO_MAXIMUM_CHANNEL_COUNT] = {"maximumChannelCount",      PHP_AMQP_INFO_TYPE_LONG           },
    [PHP_AMQP_INFO_CONNECTION_NAME] = {"connectionName",           PHP_AMQP_INFO_TYPE_NULLABLE_STRING},
    [PHP_AMQP_INFO_SASL_METHOD] = {"saslMethod",               PHP_AMQP_INFO_TYPE_SASL_METHOD    },
    [PHP_AMQP_INFO_TLS_CA_CERTIFICATE] = {"tlsCaCertificate",         PHP_AMQP_INFO_TYPE_NULLABLE_STRING},
    [PHP_AMQP_INFO_TLS_DEFAULT_CA_CERTIFICATES] = {"tlsDefaultCaCertificates", PHP_AMQP_INFO_TYPE_BOOL           },
    [PHP_AMQP_INFO_TLS_CLIENT_CERTIFICATE] = {"tlsClientCertificate",     PHP_AMQP_INFO_TYPE_NULLABLE_STRING},
    [PHP_AMQP_INFO_TLS_CLIENT_CERTIFICATE_KEY] = {"tlsClientCertificateKey",  PHP_AMQP_INFO_TYPE_NULLABLE_STRING},
    [PHP_AMQP_INFO_TLS_VERIFICATION] = {"tlsVerification",          PHP_AMQP_INFO_TYPE_BOOL           },
    [PHP_AMQP_INFO_PERSISTENT] = {"persistent",               PHP_AMQP_INFO_TYPE_BOOL           },
};

static const char *php_amqp_connection_info_type_names[] = {
    [PHP_AMQP_INFO_TYPE_STRING] = "string",
    [PHP_AMQP_INFO_TYPE_NULLABLE_STRING] = "?string",
    [PHP_AMQP_INFO_TYPE_LONG] = "int",
    [PHP_AMQP_INFO_TYPE_DOUBLE] = "float",
    [PHP_AMQP_INFO_TYPE_BOOL] = "bool",
    [PHP_AMQP_INFO_TYPE_SASL_METHOD] = "AMQP\\SaslMethod",
};

static int php_amqp_connection_info_find_field(const char *name, size_t name_len)
{
    for (int field = 0; field < PHP_AMQP_INFO_FIELD_COUNT; field++) {
        if (strlen(php_amqp_connection_info_fields[field].name) == name_len &&
            memcmp(php_amqp_connection_info_fields[field].name, name, name_len) == 0) {
            return field;
        }
    }

    return -1;
}

static zend_object *php_amqp_sasl_method_case(zend_long method)
{
    return zend_enum_get_case_cstr(
        amqp_sasl_method_class_entry,
        method == AMQP_SASL_METHOD_EXTERNAL ? "External" : "Plain"
    );
}

static void php_amqp_connection_info_set_nullable_string(zval *value, const char *str)
{
    if (str && *str) {
        ZVAL_STRING(value, str);
    } else {
        ZVAL_NULL(value);
    }
}

static void php_amqp_connection_info_defaults(zval *values)
{
    zend_long frame_max = zend_ini_long_literal("amqp.frame_max");
    zend_long channel_max = zend_ini_long_literal("amqp.channel_max");

    ZVAL_STRING(&values[PHP_AMQP_INFO_HOST], zend_ini_string_literal("amqp.host"));
    ZVAL_LONG(&values[PHP_AMQP_INFO_PORT], zend_ini_long_literal("amqp.port"));
    ZVAL_STRING(&values[PHP_AMQP_INFO_VHOST], zend_ini_string_literal("amqp.vhost"));
    ZVAL_STRING(&values[PHP_AMQP_INFO_LOGIN], zend_ini_string_literal("amqp.login"));
    ZVAL_STRING(&values[PHP_AMQP_INFO_PASSWORD], zend_ini_string_literal("amqp.password"));
    ZVAL_DOUBLE(&values[PHP_AMQP_INFO_CONNECT_TIMEOUT], zend_ini_double_literal("amqp.connect_timeout"));
    ZVAL_DOUBLE(&values[PHP_AMQP_INFO_READ_TIMEOUT], zend_ini_double_literal("amqp.read_timeout"));
    ZVAL_DOUBLE(&values[PHP_AMQP_INFO_WRITE_TIMEOUT], zend_ini_double_literal("amqp.write_timeout"));
    ZVAL_DOUBLE(&values[PHP_AMQP_INFO_RPC_TIMEOUT], zend_ini_double_literal("amqp.rpc_timeout"));
    ZVAL_LONG(&values[PHP_AMQP_INFO_HEARTBEAT_INTERVAL], zend_ini_long_literal("amqp.heartbeat"));
    ZVAL_LONG(&values[PHP_AMQP_INFO_MAXIMUM_FRAME_SIZE], frame_max > 0 ? frame_max : PHP_AMQP_DEFAULT_FRAME_MAX);
    ZVAL_LONG(
        &values[PHP_AMQP_INFO_MAXIMUM_CHANNEL_COUNT],
        channel_max > 0 ? channel_max : PHP_AMQP_DEFAULT_CHANNEL_MAX
    );
    ZVAL_NULL(&values[PHP_AMQP_INFO_CONNECTION_NAME]);
    ZVAL_OBJ_COPY(
        &values[PHP_AMQP_INFO_SASL_METHOD],
        php_amqp_sasl_method_case(zend_ini_long_literal("amqp.sasl_method"))
    );
    php_amqp_connection_info_set_nullable_string(
        &values[PHP_AMQP_INFO_TLS_CA_CERTIFICATE],
        zend_ini_string_literal("amqp.cacert")
    );
    ZVAL_BOOL(&values[PHP_AMQP_INFO_TLS_DEFAULT_CA_CERTIFICATES], zend_ini_long_literal("amqp.default_ca") != 0);
    php_amqp_connection_info_set_nullable_string(
        &values[PHP_AMQP_INFO_TLS_CLIENT_CERTIFICATE],
        zend_ini_string_literal("amqp.cert")
    );
    php_amqp_connection_info_set_nullable_string(
        &values[PHP_AMQP_INFO_TLS_CLIENT_CERTIFICATE_KEY],
        zend_ini_string_literal("amqp.key")
    );
    bool verify = true;
    const char *verify_setting = zend_ini_string_literal("amqp.verify");
    /* The INI handler has already validated this setting. */
    php_amqp_parse_verify(verify_setting, strlen(verify_setting), &verify);
    ZVAL_BOOL(&values[PHP_AMQP_INFO_TLS_VERIFICATION], verify);
    ZVAL_FALSE(&values[PHP_AMQP_INFO_PERSISTENT]);
}

static void php_amqp_connection_info_values_dtor(zval *values)
{
    for (int field = 0; field < PHP_AMQP_INFO_FIELD_COUNT; field++) {
        zval_ptr_dtor(&values[field]);
    }
}

static void php_amqp_connection_info_build(zval *values, zval *result)
{
    object_init_ex(result, this_ce);

    for (int field = 0; field < PHP_AMQP_INFO_FIELD_COUNT; field++) {
        zend_update_property(
            this_ce,
            Z_OBJ_P(result),
            php_amqp_connection_info_fields[field].name,
            strlen(php_amqp_connection_info_fields[field].name),
            &values[field]
        );
    }
}

/* Return a reason without exposing the value, or NULL if it is valid. */
static zend_string *php_amqp_connection_info_invalid_reason(php_amqp_connection_info_field field, zval *value)
{
    /* Every string field ends up in librabbitmq as a C string, see php_amqp_connection_info_to_params() */
    if (Z_TYPE_P(value) == IS_STRING && zend_str_has_nul_byte(Z_STR_P(value))) {
        return zend_string_init(ZEND_STRL("must not contain NUL bytes"), 0);
    }

    switch (field) {
        case PHP_AMQP_INFO_HOST:
            if (Z_STRLEN_P(value) == 0 || !php_amqp_is_valid_identifier(Z_STR_P(value))) {
                return zend_strpprintf(
                    0,
                    "must be a non-empty string of at most %d characters",
                    PHP_AMQP_MAX_IDENTIFIER_LENGTH
                );
            }
            return NULL;
        /* The RabbitMQ URI specification allows empty values, e.g. amqp://host/ selects the empty vhost */
        case PHP_AMQP_INFO_VHOST:
            if (Z_STRLEN_P(value) > PHP_AMQP_MAX_IDENTIFIER_LENGTH) {
                return zend_strpprintf(0, "must be a string of at most %d characters", PHP_AMQP_MAX_IDENTIFIER_LENGTH);
            }
            return NULL;
        case PHP_AMQP_INFO_LOGIN:
        case PHP_AMQP_INFO_PASSWORD:
            if (Z_STRLEN_P(value) > PHP_AMQP_MAX_CREDENTIALS_LENGTH) {
                return zend_strpprintf(0, "must be a string of at most %d characters", PHP_AMQP_MAX_CREDENTIALS_LENGTH);
            }
            return NULL;
        case PHP_AMQP_INFO_PORT:
            if (!php_amqp_is_valid_port(Z_LVAL_P(value))) {
                return zend_strpprintf(0, "must be between %d and %d", PHP_AMQP_MIN_PORT, PHP_AMQP_MAX_PORT);
            }
            return NULL;
        case PHP_AMQP_INFO_CONNECT_TIMEOUT:
        case PHP_AMQP_INFO_READ_TIMEOUT:
        case PHP_AMQP_INFO_WRITE_TIMEOUT:
        case PHP_AMQP_INFO_RPC_TIMEOUT:
            if (!php_amqp_is_valid_timeout(Z_DVAL_P(value))) {
                return zend_string_init(ZEND_STRL("must be greater than or equal to 0"), 0);
            }
            return NULL;
        case PHP_AMQP_INFO_HEARTBEAT_INTERVAL:
            if (!php_amqp_is_valid_heartbeat(Z_LVAL_P(value))) {
                return zend_strpprintf(0, "must be between 0 and %d", PHP_AMQP_MAX_HEARTBEAT);
            }
            return NULL;
        case PHP_AMQP_INFO_MAXIMUM_FRAME_SIZE:
            if (!php_amqp_is_valid_frame_size_max(Z_LVAL_P(value))) {
                return zend_strpprintf(0, "must be between 1 and %d", PHP_AMQP_MAX_FRAME_SIZE);
            }
            return NULL;
        case PHP_AMQP_INFO_MAXIMUM_CHANNEL_COUNT:
            if (!php_amqp_is_valid_channel_max(Z_LVAL_P(value))) {
                return zend_strpprintf(0, "must be between 1 and %d", PHP_AMQP_DEFAULT_CHANNEL_MAX);
            }
            return NULL;
        case PHP_AMQP_INFO_TLS_CA_CERTIFICATE:
        case PHP_AMQP_INFO_TLS_CLIENT_CERTIFICATE:
        case PHP_AMQP_INFO_TLS_CLIENT_CERTIFICATE_KEY:
            /* An empty path would silently select a plain TCP connection */
            if (Z_TYPE_P(value) == IS_STRING && Z_STRLEN_P(value) == 0) {
                return zend_string_init(ZEND_STRL("must not be an empty string"), 0);
            }
            return NULL;
        default:
            return NULL;
    }
}

/* Converts a value given to create() to the field type, without coercing between types except int to float */
static bool php_amqp_connection_info_accept(php_amqp_connection_info_field field, zval *value, zval *result)
{
    ZVAL_DEREF(value);

    switch (php_amqp_connection_info_fields[field].type) {
        case PHP_AMQP_INFO_TYPE_NULLABLE_STRING:
            if (Z_TYPE_P(value) == IS_NULL) {
                ZVAL_NULL(result);
                return true;
            }
            ZEND_FALLTHROUGH;
        case PHP_AMQP_INFO_TYPE_STRING:
            if (Z_TYPE_P(value) == IS_STRING) {
                ZVAL_STR_COPY(result, Z_STR_P(value));
                return true;
            }
            return false;
        case PHP_AMQP_INFO_TYPE_LONG:
            if (Z_TYPE_P(value) == IS_LONG) {
                ZVAL_LONG(result, Z_LVAL_P(value));
                return true;
            }
            return false;
        case PHP_AMQP_INFO_TYPE_DOUBLE:
            if (Z_TYPE_P(value) == IS_LONG) {
                ZVAL_DOUBLE(result, (double) Z_LVAL_P(value));
                return true;
            }
            if (Z_TYPE_P(value) == IS_DOUBLE) {
                ZVAL_DOUBLE(result, Z_DVAL_P(value));
                return true;
            }
            return false;
        case PHP_AMQP_INFO_TYPE_BOOL:
            if (Z_TYPE_P(value) == IS_TRUE || Z_TYPE_P(value) == IS_FALSE) {
                ZVAL_COPY_VALUE(result, value);
                return true;
            }
            return false;
        case PHP_AMQP_INFO_TYPE_SASL_METHOD:
            if (Z_TYPE_P(value) == IS_OBJECT && Z_OBJCE_P(value) == amqp_sasl_method_class_entry) {
                ZVAL_OBJ_COPY(result, Z_OBJ_P(value));
                return true;
            }
            return false;
    }

    return false;
}

/* Converts a connection string parameter to the field type */
static bool php_amqp_connection_info_parse_value(
    php_amqp_connection_info_field field,
    const char *value,
    size_t value_len,
    zval *result
)
{
    zend_long lval;
    double dval;

    switch (php_amqp_connection_info_fields[field].type) {
        case PHP_AMQP_INFO_TYPE_STRING:
        case PHP_AMQP_INFO_TYPE_NULLABLE_STRING:
            ZVAL_STRINGL(result, value, value_len);
            return true;
        case PHP_AMQP_INFO_TYPE_LONG:
            if (is_numeric_string(value, value_len, &lval, NULL, false) != IS_LONG) {
                return false;
            }
            ZVAL_LONG(result, lval);
            return true;
        case PHP_AMQP_INFO_TYPE_DOUBLE:
            switch (is_numeric_string(value, value_len, &lval, &dval, false)) {
                case IS_LONG:
                    ZVAL_DOUBLE(result, (double) lval);
                    return true;
                case IS_DOUBLE:
                    ZVAL_DOUBLE(result, dval);
                    return true;
                default:
                    return false;
            }
        case PHP_AMQP_INFO_TYPE_BOOL:
            if ((value_len == 4 && strncasecmp(value, "true", 4) == 0) || (value_len == 1 && *value == '1')) {
                ZVAL_TRUE(result);
                return true;
            }
            if ((value_len == 5 && strncasecmp(value, "false", 5) == 0) || (value_len == 1 && *value == '0')) {
                ZVAL_FALSE(result);
                return true;
            }
            return false;
        case PHP_AMQP_INFO_TYPE_SASL_METHOD:
            if (value_len == 5 && strncasecmp(value, "plain", 5) == 0) {
                ZVAL_OBJ_COPY(result, php_amqp_sasl_method_case(AMQP_SASL_METHOD_PLAIN));
                return true;
            }
            if (value_len == 8 && strncasecmp(value, "external", 8) == 0) {
                ZVAL_OBJ_COPY(result, php_amqp_sasl_method_case(AMQP_SASL_METHOD_EXTERNAL));
                return true;
            }
            return false;
    }

    return false;
}

/* Stores a validated value, throws and returns false if it is out of range */
static bool php_amqp_connection_info_assign(
    zval *values,
    php_amqp_connection_info_field field,
    zval *value,
    const char *context,
    const char *name
)
{
    zend_string *reason = php_amqp_connection_info_invalid_reason(field, value);

    if (reason) {
        zend_argument_value_error(1, "%s \"%s\" %s", context, name, ZSTR_VAL(reason));
        zend_string_release(reason);
        zval_ptr_dtor(value);
        return false;
    }

    zval_ptr_dtor(&values[field]);
    ZVAL_COPY_VALUE(&values[field], value);

    return true;
}

void php_amqp_connection_info_to_params(zend_object *info, amqp_connection_params *params)
{
#define PHP_AMQP_INFO_STR_OR_NULL(field)                                                                               \
    (Z_TYPE_P(PHP_AMQP_CONNECTION_INFO_PROP(info, field)) == IS_STRING &&                                              \
             Z_STRLEN_P(PHP_AMQP_CONNECTION_INFO_PROP(info, field)) > 0                                                \
         ? Z_STRVAL_P(PHP_AMQP_CONNECTION_INFO_PROP(info, field))                                                      \
         : NULL)

    params->host = Z_STRVAL_P(PHP_AMQP_CONNECTION_INFO_PROP(info, PHP_AMQP_INFO_HOST));
    params->port = (int) Z_LVAL_P(PHP_AMQP_CONNECTION_INFO_PROP(info, PHP_AMQP_INFO_PORT));
    params->vhost = Z_STRVAL_P(PHP_AMQP_CONNECTION_INFO_PROP(info, PHP_AMQP_INFO_VHOST));
    params->login = Z_STRVAL_P(PHP_AMQP_CONNECTION_INFO_PROP(info, PHP_AMQP_INFO_LOGIN));
    params->password = Z_STRVAL_P(PHP_AMQP_CONNECTION_INFO_PROP(info, PHP_AMQP_INFO_PASSWORD));
    params->connect_timeout = Z_DVAL_P(PHP_AMQP_CONNECTION_INFO_PROP(info, PHP_AMQP_INFO_CONNECT_TIMEOUT));
    params->read_timeout = Z_DVAL_P(PHP_AMQP_CONNECTION_INFO_PROP(info, PHP_AMQP_INFO_READ_TIMEOUT));
    params->write_timeout = Z_DVAL_P(PHP_AMQP_CONNECTION_INFO_PROP(info, PHP_AMQP_INFO_WRITE_TIMEOUT));
    params->rpc_timeout = Z_DVAL_P(PHP_AMQP_CONNECTION_INFO_PROP(info, PHP_AMQP_INFO_RPC_TIMEOUT));
    params->heartbeat = (int) Z_LVAL_P(PHP_AMQP_CONNECTION_INFO_PROP(info, PHP_AMQP_INFO_HEARTBEAT_INTERVAL));
    params->frame_max = (int) Z_LVAL_P(PHP_AMQP_CONNECTION_INFO_PROP(info, PHP_AMQP_INFO_MAXIMUM_FRAME_SIZE));
    params->channel_max = (int) Z_LVAL_P(PHP_AMQP_CONNECTION_INFO_PROP(info, PHP_AMQP_INFO_MAXIMUM_CHANNEL_COUNT));
    params->connection_name = PHP_AMQP_INFO_STR_OR_NULL(PHP_AMQP_INFO_CONNECTION_NAME);
    params->sasl_method = (int) Z_LVAL_P(
        zend_enum_fetch_case_value(Z_OBJ_P(PHP_AMQP_CONNECTION_INFO_PROP(info, PHP_AMQP_INFO_SASL_METHOD)))
    );
    params->cacert = PHP_AMQP_INFO_STR_OR_NULL(PHP_AMQP_INFO_TLS_CA_CERTIFICATE);
    params->default_ca =
        Z_TYPE_P(PHP_AMQP_CONNECTION_INFO_PROP(info, PHP_AMQP_INFO_TLS_DEFAULT_CA_CERTIFICATES)) == IS_TRUE;
    params->cert = PHP_AMQP_INFO_STR_OR_NULL(PHP_AMQP_INFO_TLS_CLIENT_CERTIFICATE);
    params->key = PHP_AMQP_INFO_STR_OR_NULL(PHP_AMQP_INFO_TLS_CLIENT_CERTIFICATE_KEY);
    params->verify = Z_TYPE_P(PHP_AMQP_CONNECTION_INFO_PROP(info, PHP_AMQP_INFO_TLS_VERIFICATION)) == IS_TRUE;

#undef PHP_AMQP_INFO_STR_OR_NULL
}

zend_string *php_amqp_connection_info_key(zend_object *info)
{
    smart_str key = {0};

    for (int field = 0; field < PHP_AMQP_INFO_FIELD_COUNT; field++) {
        zval *value = PHP_AMQP_CONNECTION_INFO_PROP(info, field);

        smart_str_append_long(&key, field);
        smart_str_appendc(&key, '=');

        switch (Z_TYPE_P(value)) {
            case IS_STRING:
                /* Length-prefixed so that separators inside values cannot make different infos produce the same key */
                smart_str_append_unsigned(&key, Z_STRLEN_P(value));
                smart_str_appendc(&key, ':');
                smart_str_append(&key, Z_STR_P(value));
                break;
            case IS_LONG:
                smart_str_append_long(&key, Z_LVAL_P(value));
                break;
            case IS_DOUBLE:
                smart_str_append_double(&key, Z_DVAL_P(value), 17, false);
                break;
            case IS_TRUE:
                smart_str_appendc(&key, 't');
                break;
            case IS_FALSE:
                smart_str_appendc(&key, 'f');
                break;
            case IS_OBJECT:
                smart_str_append_long(&key, Z_LVAL_P(zend_enum_fetch_case_value(Z_OBJ_P(value))));
                break;
            default:
                smart_str_appendc(&key, 'n');
                break;
        }

        smart_str_appendc(&key, ';');
    }

    return smart_str_extract(&key);
}

void php_amqp_connection_info_with(zend_object *info, php_amqp_connection_info_field field, zval *value, zval *result)
{
    zval values[PHP_AMQP_INFO_FIELD_COUNT];

    for (int i = 0; i < PHP_AMQP_INFO_FIELD_COUNT; i++) {
        ZVAL_COPY(&values[i], i == (int) field ? value : PHP_AMQP_CONNECTION_INFO_PROP(info, i));
    }

    php_amqp_connection_info_build(values, result);
    php_amqp_connection_info_values_dtor(values);
}

/* Returns a copy with the field replaced, or throws if the value is out of range. Takes ownership of value */
static void php_amqp_connection_info_wither(
    zval *this_zv,
    php_amqp_connection_info_field field,
    zval *value,
    zval *return_value
)
{
    zend_string *reason = php_amqp_connection_info_invalid_reason(field, value);

    if (reason) {
        zval_ptr_dtor(value);
        zend_argument_value_error(1, "%s", ZSTR_VAL(reason));
        zend_string_release(reason);
        RETURN_THROWS();
    }

    php_amqp_connection_info_with(Z_OBJ_P(this_zv), field, value, return_value);
    zval_ptr_dtor(value);
}

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::host(host) */
static PHP_METHOD(amqp_connection_info_class, host)
{
    zend_string *host;
    zval value;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "S", &host) == FAILURE) {
        RETURN_THROWS();
    }

    ZVAL_STR_COPY(&value, host);
    php_amqp_connection_info_wither(ZEND_THIS, PHP_AMQP_INFO_HOST, &value, return_value);
}
/* }}} */

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::port(port) */
static PHP_METHOD(amqp_connection_info_class, port)
{
    zend_long port;
    zval value;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "l", &port) == FAILURE) {
        RETURN_THROWS();
    }

    ZVAL_LONG(&value, port);
    php_amqp_connection_info_wither(ZEND_THIS, PHP_AMQP_INFO_PORT, &value, return_value);
}
/* }}} */

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::vhost(vhost) */
static PHP_METHOD(amqp_connection_info_class, vhost)
{
    zend_string *vhost;
    zval value;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "S", &vhost) == FAILURE) {
        RETURN_THROWS();
    }

    ZVAL_STR_COPY(&value, vhost);
    php_amqp_connection_info_wither(ZEND_THIS, PHP_AMQP_INFO_VHOST, &value, return_value);
}
/* }}} */

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::login(login) */
static PHP_METHOD(amqp_connection_info_class, login)
{
    zend_string *login;
    zval value;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "S", &login) == FAILURE) {
        RETURN_THROWS();
    }

    ZVAL_STR_COPY(&value, login);
    php_amqp_connection_info_wither(ZEND_THIS, PHP_AMQP_INFO_LOGIN, &value, return_value);
}
/* }}} */

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::password(password) */
static PHP_METHOD(amqp_connection_info_class, password)
{
    zend_string *password;
    zval value;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "S", &password) == FAILURE) {
        RETURN_THROWS();
    }

    ZVAL_STR_COPY(&value, password);
    php_amqp_connection_info_wither(ZEND_THIS, PHP_AMQP_INFO_PASSWORD, &value, return_value);
}
/* }}} */

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::connectTimeout(connectTimeout) */
static PHP_METHOD(amqp_connection_info_class, connectTimeout)
{
    double connectTimeout;
    zval value;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "d", &connectTimeout) == FAILURE) {
        RETURN_THROWS();
    }

    ZVAL_DOUBLE(&value, connectTimeout);
    php_amqp_connection_info_wither(ZEND_THIS, PHP_AMQP_INFO_CONNECT_TIMEOUT, &value, return_value);
}
/* }}} */

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::readTimeout(readTimeout) */
static PHP_METHOD(amqp_connection_info_class, readTimeout)
{
    double readTimeout;
    zval value;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "d", &readTimeout) == FAILURE) {
        RETURN_THROWS();
    }

    ZVAL_DOUBLE(&value, readTimeout);
    php_amqp_connection_info_wither(ZEND_THIS, PHP_AMQP_INFO_READ_TIMEOUT, &value, return_value);
}
/* }}} */

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::writeTimeout(writeTimeout) */
static PHP_METHOD(amqp_connection_info_class, writeTimeout)
{
    double writeTimeout;
    zval value;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "d", &writeTimeout) == FAILURE) {
        RETURN_THROWS();
    }

    ZVAL_DOUBLE(&value, writeTimeout);
    php_amqp_connection_info_wither(ZEND_THIS, PHP_AMQP_INFO_WRITE_TIMEOUT, &value, return_value);
}
/* }}} */

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::rpcTimeout(rpcTimeout) */
static PHP_METHOD(amqp_connection_info_class, rpcTimeout)
{
    double rpcTimeout;
    zval value;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "d", &rpcTimeout) == FAILURE) {
        RETURN_THROWS();
    }

    ZVAL_DOUBLE(&value, rpcTimeout);
    php_amqp_connection_info_wither(ZEND_THIS, PHP_AMQP_INFO_RPC_TIMEOUT, &value, return_value);
}
/* }}} */

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::heartbeatInterval(heartbeatInterval) */
static PHP_METHOD(amqp_connection_info_class, heartbeatInterval)
{
    zend_long heartbeatInterval;
    zval value;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "l", &heartbeatInterval) == FAILURE) {
        RETURN_THROWS();
    }

    ZVAL_LONG(&value, heartbeatInterval);
    php_amqp_connection_info_wither(ZEND_THIS, PHP_AMQP_INFO_HEARTBEAT_INTERVAL, &value, return_value);
}
/* }}} */

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::maximumFrameSize(maximumFrameSize) */
static PHP_METHOD(amqp_connection_info_class, maximumFrameSize)
{
    zend_long maximumFrameSize;
    zval value;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "l", &maximumFrameSize) == FAILURE) {
        RETURN_THROWS();
    }

    ZVAL_LONG(&value, maximumFrameSize);
    php_amqp_connection_info_wither(ZEND_THIS, PHP_AMQP_INFO_MAXIMUM_FRAME_SIZE, &value, return_value);
}
/* }}} */

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::maximumChannelCount(maximumChannelCount) */
static PHP_METHOD(amqp_connection_info_class, maximumChannelCount)
{
    zend_long maximumChannelCount;
    zval value;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "l", &maximumChannelCount) == FAILURE) {
        RETURN_THROWS();
    }

    ZVAL_LONG(&value, maximumChannelCount);
    php_amqp_connection_info_wither(ZEND_THIS, PHP_AMQP_INFO_MAXIMUM_CHANNEL_COUNT, &value, return_value);
}
/* }}} */

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::connectionName(connectionName) */
static PHP_METHOD(amqp_connection_info_class, connectionName)
{
    zend_string *connectionName = NULL;
    zval value;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "S!", &connectionName) == FAILURE) {
        RETURN_THROWS();
    }

    if (connectionName) {
        ZVAL_STR_COPY(&value, connectionName);
    } else {
        ZVAL_NULL(&value);
    }
    php_amqp_connection_info_wither(ZEND_THIS, PHP_AMQP_INFO_CONNECTION_NAME, &value, return_value);
}
/* }}} */

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::saslMethod(saslMethod) */
static PHP_METHOD(amqp_connection_info_class, saslMethod)
{
    zval *saslMethod;
    zval value;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "O", &saslMethod, amqp_sasl_method_class_entry) == FAILURE) {
        RETURN_THROWS();
    }

    ZVAL_COPY(&value, saslMethod);
    php_amqp_connection_info_wither(ZEND_THIS, PHP_AMQP_INFO_SASL_METHOD, &value, return_value);
}
/* }}} */

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::tlsCaCertificate(tlsCaCertificate) */
static PHP_METHOD(amqp_connection_info_class, tlsCaCertificate)
{
    zend_string *tlsCaCertificate = NULL;
    zval value;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "S!", &tlsCaCertificate) == FAILURE) {
        RETURN_THROWS();
    }

    if (tlsCaCertificate) {
        ZVAL_STR_COPY(&value, tlsCaCertificate);
    } else {
        ZVAL_NULL(&value);
    }
    php_amqp_connection_info_wither(ZEND_THIS, PHP_AMQP_INFO_TLS_CA_CERTIFICATE, &value, return_value);
}
/* }}} */

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::tlsDefaultCaCertificates(tlsDefaultCaCertificates) */
static PHP_METHOD(amqp_connection_info_class, tlsDefaultCaCertificates)
{
    bool tlsDefaultCaCertificates;
    zval value;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "b", &tlsDefaultCaCertificates) == FAILURE) {
        RETURN_THROWS();
    }

    ZVAL_BOOL(&value, tlsDefaultCaCertificates);
    php_amqp_connection_info_wither(ZEND_THIS, PHP_AMQP_INFO_TLS_DEFAULT_CA_CERTIFICATES, &value, return_value);
}
/* }}} */

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::tlsClientCertificate(tlsClientCertificate) */
static PHP_METHOD(amqp_connection_info_class, tlsClientCertificate)
{
    zend_string *tlsClientCertificate = NULL;
    zval value;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "S!", &tlsClientCertificate) == FAILURE) {
        RETURN_THROWS();
    }

    if (tlsClientCertificate) {
        ZVAL_STR_COPY(&value, tlsClientCertificate);
    } else {
        ZVAL_NULL(&value);
    }
    php_amqp_connection_info_wither(ZEND_THIS, PHP_AMQP_INFO_TLS_CLIENT_CERTIFICATE, &value, return_value);
}
/* }}} */

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::tlsClientCertificateKey(tlsClientCertificateKey) */
static PHP_METHOD(amqp_connection_info_class, tlsClientCertificateKey)
{
    zend_string *tlsClientCertificateKey = NULL;
    zval value;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "S!", &tlsClientCertificateKey) == FAILURE) {
        RETURN_THROWS();
    }

    if (tlsClientCertificateKey) {
        ZVAL_STR_COPY(&value, tlsClientCertificateKey);
    } else {
        ZVAL_NULL(&value);
    }
    php_amqp_connection_info_wither(ZEND_THIS, PHP_AMQP_INFO_TLS_CLIENT_CERTIFICATE_KEY, &value, return_value);
}
/* }}} */

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::tlsVerification(tlsVerification) */
static PHP_METHOD(amqp_connection_info_class, tlsVerification)
{
    bool tlsVerification;
    zval value;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "b", &tlsVerification) == FAILURE) {
        RETURN_THROWS();
    }

    ZVAL_BOOL(&value, tlsVerification);
    php_amqp_connection_info_wither(ZEND_THIS, PHP_AMQP_INFO_TLS_VERIFICATION, &value, return_value);
}
/* }}} */

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::persistent(persistent) */
static PHP_METHOD(amqp_connection_info_class, persistent)
{
    bool persistent;
    zval value;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "b", &persistent) == FAILURE) {
        RETURN_THROWS();
    }

    ZVAL_BOOL(&value, persistent);
    php_amqp_connection_info_wither(ZEND_THIS, PHP_AMQP_INFO_PERSISTENT, &value, return_value);
}
/* }}} */

/* {{{ proto AMQP\ConnectionInfo::__construct()
Instances are created with create() or parse() */
static PHP_METHOD(amqp_connection_info_class, __construct) { PHP_AMQP_NOPARAMS() }
/* }}} */

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::create(array parameters = [])
Create connection info from defaults overridden by the given parameters, keyed by property name */
static PHP_METHOD(amqp_connection_info_class, create)
{
    HashTable *parameters = NULL;
    zend_string *name;
    zval *value;
    zval values[PHP_AMQP_INFO_FIELD_COUNT];

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "|h", &parameters) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_connection_info_defaults(values);

    if (parameters) {
        ZEND_HASH_FOREACH_STR_KEY_VAL(parameters, name, value)
            int field = name ? php_amqp_connection_info_find_field(ZSTR_VAL(name), ZSTR_LEN(name)) : -1;
            zval accepted;

            if (field < 0) {
                zend_argument_value_error(1, "contains unknown key \"%s\"", name ? ZSTR_VAL(name) : "");
                goto error;
            }

            if (!php_amqp_connection_info_accept(field, value, &accepted)) {
                zend_argument_type_error(
                    1,
                    "key \"%s\" must be of type %s, %s given",
                    ZSTR_VAL(name),
                    php_amqp_connection_info_type_names[php_amqp_connection_info_fields[field].type],
                    zend_zval_type_name(value)
                );
                goto error;
            }

            if (!php_amqp_connection_info_assign(values, field, &accepted, "key", ZSTR_VAL(name))) {
                goto error;
            }
        ZEND_HASH_FOREACH_END();
    }

    php_amqp_connection_info_build(values, return_value);
    php_amqp_connection_info_values_dtor(values);
    return;

error:
    php_amqp_connection_info_values_dtor(values);
    RETURN_THROWS();
}
/* }}} */

typedef struct {
    const char *name;
    php_amqp_connection_info_field field;
} php_amqp_connection_string_parameter;

/* Query parameters of the RabbitMQ URI specification, plus php-amqp specific ones */
static const php_amqp_connection_string_parameter php_amqp_connection_string_parameters[] = {
    {"heartbeat",          PHP_AMQP_INFO_HEARTBEAT_INTERVAL        },
    {"connection_timeout", PHP_AMQP_INFO_CONNECT_TIMEOUT           },
    {"channel_max",        PHP_AMQP_INFO_MAXIMUM_CHANNEL_COUNT     },
    {"frame_max",          PHP_AMQP_INFO_MAXIMUM_FRAME_SIZE        },
    {"auth_mechanism",     PHP_AMQP_INFO_SASL_METHOD               },
    {"cacertfile",         PHP_AMQP_INFO_TLS_CA_CERTIFICATE        },
    {"certfile",           PHP_AMQP_INFO_TLS_CLIENT_CERTIFICATE    },
    {"keyfile",            PHP_AMQP_INFO_TLS_CLIENT_CERTIFICATE_KEY},
    {"verify",             PHP_AMQP_INFO_TLS_VERIFICATION          },
    {"read_timeout",       PHP_AMQP_INFO_READ_TIMEOUT              },
    {"write_timeout",      PHP_AMQP_INFO_WRITE_TIMEOUT             },
    {"rpc_timeout",        PHP_AMQP_INFO_RPC_TIMEOUT               },
    {"connection_name",    PHP_AMQP_INFO_CONNECTION_NAME           },
    {"persistent",         PHP_AMQP_INFO_PERSISTENT                },
    {NULL,                 0                                       },
};

static bool php_amqp_connection_info_parse_query(zval *values, char *query, size_t query_len)
{
    char *end = query + query_len;

    /* Split before decoding, using the full length. A literal NUL must not hide the rest of the query. */
    while (query < end) {
        char *pair = query;
        char *separator = memchr(pair, '&', end - pair);
        char *pair_end = separator ? separator : end;
        query = separator ? separator + 1 : end;
        if (pair == pair_end) {
            continue;
        }

        char *equals = memchr(pair, '=', pair_end - pair);
        size_t pair_len = php_url_decode(pair, (equals ? equals : pair_end) - pair);
        const char *value = "";
        size_t value_len = 0;
        const php_amqp_connection_string_parameter *parameter;
        zval parsed;

        if (zend_char_has_nul_byte(pair, pair_len)) {
            zend_argument_value_error(1, "must not contain NUL bytes in parameter names");
            return false;
        }

        for (parameter = php_amqp_connection_string_parameters; parameter->name; parameter++) {
            if (strcmp(parameter->name, pair) == 0) {
                break;
            }
        }

        if (!parameter->name) {
            zend_argument_value_error(1, "contains unknown parameter \"%s\"", pair);
            return false;
        }

        if (equals) {
            value = equals + 1;
            value_len = php_url_decode(equals + 1, pair_end - value);
            if (zend_char_has_nul_byte(value, value_len)) {
                zend_argument_value_error(1, "parameter \"%s\" must not contain NUL bytes", parameter->name);
                return false;
            }
        }

        if (parameter->field == PHP_AMQP_INFO_TLS_VERIFICATION) {
            /* verify_peer and verify_none as in the RabbitMQ URI specification */
            if (strcmp(value, "verify_peer") == 0) {
                value = "true";
                value_len = 4;
            } else if (strcmp(value, "verify_none") == 0) {
                value = "false";
                value_len = 5;
            }
        }

        if (!php_amqp_connection_info_parse_value(parameter->field, value, value_len, &parsed)) {
            zend_argument_value_error(
                1,
                "parameter \"%s\" must be of type %s, \"%s\" given",
                parameter->name,
                php_amqp_connection_info_type_names[php_amqp_connection_info_fields[parameter->field].type],
                value
            );
            return false;
        }

        if (strcmp(parameter->name, "connection_timeout") == 0) {
            /* Milliseconds as in the RabbitMQ URI specification */
            Z_DVAL(parsed) /= 1000;
        }

        if (!php_amqp_connection_info_assign(values, parameter->field, &parsed, "parameter", parameter->name)) {
            return false;
        }
    }

    return true;
}

static bool php_amqp_connection_info_assign_url_part(
    zval *values,
    php_amqp_connection_info_field field,
    const char *part,
    size_t part_len,
    bool decode
)
{
    zval value;

    ZVAL_STRINGL(&value, part, part_len);
    if (decode) {
        Z_STRLEN(value) = php_raw_url_decode(Z_STRVAL(value), Z_STRLEN(value));
    }

    return php_amqp_connection_info_assign(
        values,
        field,
        &value,
        "component",
        php_amqp_connection_info_fields[field].name
    );
}

/* Parses "[user[:password]@]host[:port]" as in the RabbitMQ URI specification, absent components keep the defaults */
static bool php_amqp_connection_info_parse_authority(zval *values, const char *authority, size_t authority_len)
{
    const char *end = authority + authority_len;
    const char *host = authority;
    const char *host_end;
    const char *at = zend_memrchr(authority, '@', authority_len);

    if (at) {
        const char *colon = memchr(authority, ':', at - authority);

        if (!php_amqp_connection_info_assign_url_part(
                values,
                PHP_AMQP_INFO_LOGIN,
                authority,
                (colon ? colon : at) - authority,
                true
            )) {
            return false;
        }

        if (colon && !php_amqp_connection_info_assign_url_part(
                         values,
                         PHP_AMQP_INFO_PASSWORD,
                         colon + 1,
                         at - colon - 1,
                         true
                     )) {
            return false;
        }

        host = at + 1;
    }

    if (host < end && *host == '[') {
        /* IPv6 literal */
        const char *bracket = memchr(host, ']', end - host);

        if (!bracket || (bracket + 1 < end && bracket[1] != ':')) {
            zend_argument_value_error(1, "must be a valid amqp:// or amqps:// URI");
            return false;
        }

        if (!php_amqp_connection_info_assign_url_part(
                values,
                PHP_AMQP_INFO_HOST,
                host + 1,
                bracket - host - 1,
                false
            )) {
            return false;
        }

        host_end = bracket + 1;
    } else {
        host_end = memchr(host, ':', end - host);
        if (!host_end) {
            host_end = end;
        }

        if (host_end > host &&
            !php_amqp_connection_info_assign_url_part(values, PHP_AMQP_INFO_HOST, host, host_end - host, true)) {
            return false;
        }
    }

    /* An empty port keeps the default */
    if (host_end + 1 < end) {
        const char *port = host_end + 1;
        zend_long port_value = 0;

        for (const char *digit = port; digit < end; digit++) {
            if (*digit < '0' || *digit > '9') {
                zend_argument_value_error(1, "must be a valid amqp:// or amqps:// URI");
                return false;
            }
            if (port_value <= PHP_AMQP_MAX_PORT) {
                port_value = port_value * 10 + (*digit - '0');
            }
        }

        zval value;
        ZVAL_LONG(&value, port_value);
        if (!php_amqp_connection_info_assign(values, PHP_AMQP_INFO_PORT, &value, "component", "port")) {
            return false;
        }
    }

    return true;
}

/* {{{ proto AMQP\ConnectionInfo AMQP\ConnectionInfo::parse(string connectionString)
Create connection info from an amqp:// or amqps:// URI */
static PHP_METHOD(amqp_connection_info_class, parse)
{
    zend_string *connection_string;
    zval values[PHP_AMQP_INFO_FIELD_COUNT];
    const char *uri, *end, *authority, *authority_end, *path, *query;
    bool tls;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "S", &connection_string) == FAILURE) {
        RETURN_THROWS();
    }

    uri = ZSTR_VAL(connection_string);
    end = uri + ZSTR_LEN(connection_string);

    const char *colon = memchr(uri, ':', ZSTR_LEN(connection_string));
    if (!colon || colon == uri) {
        zend_argument_value_error(1, "must be a valid amqp:// or amqps:// URI");
        RETURN_THROWS();
    }

    if (zend_binary_strcasecmp(uri, colon - uri, ZEND_STRL("amqps")) == 0) {
        tls = true;
    } else if (zend_binary_strcasecmp(uri, colon - uri, ZEND_STRL("amqp")) == 0) {
        tls = false;
    } else {
        zend_argument_value_error(1, "must use the amqp or amqps scheme");
        RETURN_THROWS();
    }

    if (end - colon < 3 || colon[1] != '/' || colon[2] != '/' || memchr(uri, '#', ZSTR_LEN(connection_string))) {
        zend_argument_value_error(1, "must be a valid amqp:// or amqps:// URI");
        RETURN_THROWS();
    }

    authority = colon + 3;
    query = memchr(authority, '?', end - authority);
    if (!query) {
        query = end;
    }
    path = memchr(authority, '/', query - authority);
    authority_end = path ? path : query;

    php_amqp_connection_info_defaults(values);

    if (tls) {
        zval_ptr_dtor(&values[PHP_AMQP_INFO_PORT]);
        ZVAL_LONG(&values[PHP_AMQP_INFO_PORT], 5671);
        zval_ptr_dtor(&values[PHP_AMQP_INFO_TLS_DEFAULT_CA_CERTIFICATES]);
        ZVAL_TRUE(&values[PHP_AMQP_INFO_TLS_DEFAULT_CA_CERTIFICATES]);
    }

    if (!php_amqp_connection_info_parse_authority(values, authority, authority_end - authority)) {
        goto error;
    }

    /* No path keeps the default vhost, "/" selects the empty vhost and "/%2F" the vhost named "/" */
    if (path) {
        if (memchr(path + 1, '/', query - path - 1)) {
            zend_argument_value_error(1, "must encode \"/\" in the vhost as %%2F");
            goto error;
        }

        if (!php_amqp_connection_info_assign_url_part(values, PHP_AMQP_INFO_VHOST, path + 1, query - path - 1, true)) {
            goto error;
        }
    }

    if (query < end) {
        size_t query_len = end - query - 1;
        char *query_copy = estrndup(query + 1, query_len);
        bool parsed = php_amqp_connection_info_parse_query(values, query_copy, query_len);
        efree(query_copy);

        if (!parsed) {
            goto error;
        }
    }

    if (tls && Z_TYPE(values[PHP_AMQP_INFO_TLS_CA_CERTIFICATE]) == IS_STRING) {
        /* An explicit CA certificate replaces the default ones */
        ZVAL_FALSE(&values[PHP_AMQP_INFO_TLS_DEFAULT_CA_CERTIFICATES]);
    }

    php_amqp_connection_info_build(values, return_value);
    php_amqp_connection_info_values_dtor(values);
    return;

error:
    php_amqp_connection_info_values_dtor(values);
    RETURN_THROWS();
}
/* }}} */

ZEND_BEGIN_ARG_INFO_EX(arginfo_amqp_connection_info_class___construct, ZEND_SEND_BY_VAL, ZEND_RETURN_VALUE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_amqp_connection_info_class_create, 0, 0, self, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, parameters, IS_ARRAY, 0, "[]")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_amqp_connection_info_class_parse, 0, 1, self, 0)
    ZEND_ARG_TYPE_INFO(0, connectionString, IS_STRING, 0)
ZEND_END_ARG_INFO()

#define PHP_AMQP_CONNECTION_INFO_WITHER_ARGINFO(method, type, nullable)                                                \
    ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_amqp_connection_info_class_##method, 0, 1, self, 0)                 \
        ZEND_ARG_TYPE_INFO(0, method, type, nullable)                                                                  \
    ZEND_END_ARG_INFO()

PHP_AMQP_CONNECTION_INFO_WITHER_ARGINFO(host, IS_STRING, 0)
PHP_AMQP_CONNECTION_INFO_WITHER_ARGINFO(port, IS_LONG, 0)
PHP_AMQP_CONNECTION_INFO_WITHER_ARGINFO(vhost, IS_STRING, 0)
PHP_AMQP_CONNECTION_INFO_WITHER_ARGINFO(login, IS_STRING, 0)
PHP_AMQP_CONNECTION_INFO_WITHER_ARGINFO(password, IS_STRING, 0)
PHP_AMQP_CONNECTION_INFO_WITHER_ARGINFO(connectTimeout, IS_DOUBLE, 0)
PHP_AMQP_CONNECTION_INFO_WITHER_ARGINFO(readTimeout, IS_DOUBLE, 0)
PHP_AMQP_CONNECTION_INFO_WITHER_ARGINFO(writeTimeout, IS_DOUBLE, 0)
PHP_AMQP_CONNECTION_INFO_WITHER_ARGINFO(rpcTimeout, IS_DOUBLE, 0)
PHP_AMQP_CONNECTION_INFO_WITHER_ARGINFO(heartbeatInterval, IS_LONG, 0)
PHP_AMQP_CONNECTION_INFO_WITHER_ARGINFO(maximumFrameSize, IS_LONG, 0)
PHP_AMQP_CONNECTION_INFO_WITHER_ARGINFO(maximumChannelCount, IS_LONG, 0)
PHP_AMQP_CONNECTION_INFO_WITHER_ARGINFO(connectionName, IS_STRING, 1)
PHP_AMQP_CONNECTION_INFO_WITHER_ARGINFO(tlsCaCertificate, IS_STRING, 1)
PHP_AMQP_CONNECTION_INFO_WITHER_ARGINFO(tlsDefaultCaCertificates, _IS_BOOL, 0)
PHP_AMQP_CONNECTION_INFO_WITHER_ARGINFO(tlsClientCertificate, IS_STRING, 1)
PHP_AMQP_CONNECTION_INFO_WITHER_ARGINFO(tlsClientCertificateKey, IS_STRING, 1)
PHP_AMQP_CONNECTION_INFO_WITHER_ARGINFO(tlsVerification, _IS_BOOL, 0)
PHP_AMQP_CONNECTION_INFO_WITHER_ARGINFO(persistent, _IS_BOOL, 0)

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_amqp_connection_info_class_saslMethod, 0, 1, self, 0)
    ZEND_ARG_OBJ_INFO(0, saslMethod, AMQP\\SaslMethod, 0)
ZEND_END_ARG_INFO()

zend_function_entry amqp_connection_info_class_functions[] = {
    PHP_ME(amqp_connection_info_class, __construct, arginfo_amqp_connection_info_class___construct, ZEND_ACC_PRIVATE)
    PHP_ME(amqp_connection_info_class, create, arginfo_amqp_connection_info_class_create, ZEND_ACC_PUBLIC | ZEND_ACC_STATIC)
    PHP_ME(amqp_connection_info_class, parse, arginfo_amqp_connection_info_class_parse, ZEND_ACC_PUBLIC | ZEND_ACC_STATIC)
    PHP_ME(amqp_connection_info_class, host, arginfo_amqp_connection_info_class_host, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_info_class, port, arginfo_amqp_connection_info_class_port, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_info_class, vhost, arginfo_amqp_connection_info_class_vhost, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_info_class, login, arginfo_amqp_connection_info_class_login, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_info_class, password, arginfo_amqp_connection_info_class_password, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_info_class, connectTimeout, arginfo_amqp_connection_info_class_connectTimeout, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_info_class, readTimeout, arginfo_amqp_connection_info_class_readTimeout, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_info_class, writeTimeout, arginfo_amqp_connection_info_class_writeTimeout, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_info_class, rpcTimeout, arginfo_amqp_connection_info_class_rpcTimeout, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_info_class, heartbeatInterval, arginfo_amqp_connection_info_class_heartbeatInterval, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_info_class, maximumFrameSize, arginfo_amqp_connection_info_class_maximumFrameSize, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_info_class, maximumChannelCount, arginfo_amqp_connection_info_class_maximumChannelCount, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_info_class, connectionName, arginfo_amqp_connection_info_class_connectionName, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_info_class, saslMethod, arginfo_amqp_connection_info_class_saslMethod, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_info_class, tlsCaCertificate, arginfo_amqp_connection_info_class_tlsCaCertificate, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_info_class, tlsDefaultCaCertificates, arginfo_amqp_connection_info_class_tlsDefaultCaCertificates, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_info_class, tlsClientCertificate, arginfo_amqp_connection_info_class_tlsClientCertificate, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_info_class, tlsClientCertificateKey, arginfo_amqp_connection_info_class_tlsClientCertificateKey, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_info_class, tlsVerification, arginfo_amqp_connection_info_class_tlsVerification, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_connection_info_class, persistent, arginfo_amqp_connection_info_class_persistent, ZEND_ACC_PUBLIC)

    {NULL, NULL, NULL}
};

static void php_amqp_mark_parameter_sensitive(const char *method, uint32_t offset)
{
    zend_function *function = zend_hash_str_find_ptr(&this_ce->function_table, method, strlen(method));

    ZEND_ASSERT(function != NULL);
    zend_add_parameter_attribute(function, offset, ZSTR_KNOWN(ZEND_STR_SENSITIVEPARAMETER), 0);
}

PHP_MINIT_FUNCTION(amqp_connection_info)
{
    zend_class_entry ce;

    INIT_NS_CLASS_ENTRY(ce, "AMQP", "ConnectionInfo", amqp_connection_info_class_functions);
    this_ce = zend_register_internal_class(&ce);
    this_ce->ce_flags |= ZEND_ACC_FINAL | ZEND_ACC_READONLY_CLASS | ZEND_ACC_NOT_SERIALIZABLE;

    for (int field = 0; field < PHP_AMQP_INFO_FIELD_COUNT; field++) {
        const php_amqp_connection_info_field_spec *spec = &php_amqp_connection_info_fields[field];
        zend_string *name = zend_string_init(spec->name, strlen(spec->name), 1);
        zend_type type;
        zval undef;

        switch (spec->type) {
            case PHP_AMQP_INFO_TYPE_STRING:
                type = (zend_type) ZEND_TYPE_INIT_CODE(IS_STRING, 0, 0);
                break;
            case PHP_AMQP_INFO_TYPE_NULLABLE_STRING:
                type = (zend_type) ZEND_TYPE_INIT_CODE(IS_STRING, 1, 0);
                break;
            case PHP_AMQP_INFO_TYPE_LONG:
                type = (zend_type) ZEND_TYPE_INIT_CODE(IS_LONG, 0, 0);
                break;
            case PHP_AMQP_INFO_TYPE_DOUBLE:
                type = (zend_type) ZEND_TYPE_INIT_CODE(IS_DOUBLE, 0, 0);
                break;
            case PHP_AMQP_INFO_TYPE_BOOL:
                type = (zend_type) ZEND_TYPE_INIT_CODE(_IS_BOOL, 0, 0);
                break;
            case PHP_AMQP_INFO_TYPE_SASL_METHOD:
                type = (zend_type) ZEND_TYPE_INIT_CLASS(zend_string_init(ZEND_STRL("AMQP\\SaslMethod"), 1), 0, 0);
                break;
        }

        /* Readonly properties have no default value */
        ZVAL_UNDEF(&undef);
        zend_declare_typed_property(this_ce, name, &undef, ZEND_ACC_PUBLIC | ZEND_ACC_READONLY, NULL, type);
        zend_string_release(name);
    }

    php_amqp_mark_parameter_sensitive("password", 0);
    php_amqp_mark_parameter_sensitive("parse", 0);
    php_amqp_mark_parameter_sensitive("create", 0);

    return SUCCESS;
}
