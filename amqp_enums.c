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
#include "zend_enum.h"

#if HAVE_LIBRABBITMQ_NEW_LAYOUT
    #include <rabbitmq-c/amqp.h>
#else
    #include <amqp.h>
#endif

#include "php_amqp.h"
#include "amqp_enums.h"

zend_class_entry *amqp_exchange_type_class_entry;
zend_class_entry *amqp_sasl_method_class_entry;
zend_class_entry *amqp_delivery_mode_class_entry;
zend_class_entry *amqp_queue_flags_class_entry;
zend_class_entry *amqp_exchange_flags_class_entry;
zend_class_entry *amqp_consume_flags_class_entry;
zend_class_entry *amqp_ack_flags_class_entry;
zend_class_entry *amqp_delete_flags_class_entry;
zend_class_entry *amqp_publish_flags_class_entry;

bool php_amqp_enum_or_long(zend_class_entry *enum_ce, zval *value, zend_long *result)
{
    if (Z_TYPE_P(value) == IS_LONG) {
        *result = Z_LVAL_P(value);
        return true;
    }

    if (Z_TYPE_P(value) == IS_OBJECT && Z_OBJCE_P(value) == enum_ce) {
        *result = Z_LVAL_P(zend_enum_fetch_case_value(Z_OBJ_P(value)));
        return true;
    }

    return false;
}

static void php_amqp_enum_add_string_case(zend_class_entry *ce, const char *name, const char *value)
{
    zval case_value;
    ZVAL_STR(&case_value, zend_string_init_interned(value, strlen(value), 1));
    zend_enum_add_case_cstr(ce, name, &case_value);
}

static void php_amqp_enum_add_long_case(zend_class_entry *ce, const char *name, zend_long value)
{
    zval case_value;
    ZVAL_LONG(&case_value, value);
    zend_enum_add_case_cstr(ce, name, &case_value);
}

/* {{{ proto AMQP\QueueFlags::__construct()
Flag classes only hold constants */
static PHP_METHOD(amqp_flags_class, __construct) { PHP_AMQP_NOPARAMS() }
/* }}} */

ZEND_BEGIN_ARG_INFO_EX(arginfo_amqp_flags_class__construct, ZEND_SEND_BY_VAL, ZEND_RETURN_VALUE, 0)
ZEND_END_ARG_INFO()

zend_function_entry amqp_flags_class_functions[] = {
    PHP_ME(amqp_flags_class, __construct, arginfo_amqp_flags_class__construct, ZEND_ACC_PRIVATE)

    {NULL, NULL, NULL}
};

static zend_class_entry *php_amqp_register_flags_class(const char *name)
{
    zend_class_entry ce, *flags_ce;

    INIT_CLASS_ENTRY_EX(ce, name, strlen(name), amqp_flags_class_functions);
    flags_ce = zend_register_internal_class(&ce);
    flags_ce->ce_flags |= ZEND_ACC_FINAL | ZEND_ACC_NOT_SERIALIZABLE;

    zend_declare_class_constant_long(flags_ce, ZEND_STRL("NOPARAM"), AMQP_NOPARAM);

    return flags_ce;
}

PHP_MINIT_FUNCTION(amqp_enums)
{
    amqp_exchange_type_class_entry = zend_register_internal_enum("AMQP\\ExchangeType", IS_STRING, NULL);
    amqp_exchange_type_class_entry->ce_flags |= ZEND_ACC_FINAL; /* like userland enums, not implied before PHP 8.3 */
    php_amqp_enum_add_string_case(amqp_exchange_type_class_entry, "Direct", AMQP_EX_TYPE_DIRECT);
    php_amqp_enum_add_string_case(amqp_exchange_type_class_entry, "Fanout", AMQP_EX_TYPE_FANOUT);
    php_amqp_enum_add_string_case(amqp_exchange_type_class_entry, "Topic", AMQP_EX_TYPE_TOPIC);
    php_amqp_enum_add_string_case(amqp_exchange_type_class_entry, "Headers", AMQP_EX_TYPE_HEADERS);

    amqp_sasl_method_class_entry = zend_register_internal_enum("AMQP\\SaslMethod", IS_LONG, NULL);
    amqp_sasl_method_class_entry->ce_flags |= ZEND_ACC_FINAL; /* like userland enums, not implied before PHP 8.3 */
    php_amqp_enum_add_long_case(amqp_sasl_method_class_entry, "Plain", AMQP_SASL_METHOD_PLAIN);
    php_amqp_enum_add_long_case(amqp_sasl_method_class_entry, "External", AMQP_SASL_METHOD_EXTERNAL);

    amqp_delivery_mode_class_entry = zend_register_internal_enum("AMQP\\DeliveryMode", IS_LONG, NULL);
    amqp_delivery_mode_class_entry->ce_flags |= ZEND_ACC_FINAL; /* like userland enums, not implied before PHP 8.3 */
    php_amqp_enum_add_long_case(amqp_delivery_mode_class_entry, "Transient", AMQP_DELIVERY_NONPERSISTENT);
    php_amqp_enum_add_long_case(amqp_delivery_mode_class_entry, "Persistent", AMQP_DELIVERY_PERSISTENT);

    amqp_queue_flags_class_entry = php_amqp_register_flags_class("AMQP\\QueueFlags");
    zend_declare_class_constant_long(amqp_queue_flags_class_entry, ZEND_STRL("DURABLE"), AMQP_DURABLE);
    zend_declare_class_constant_long(amqp_queue_flags_class_entry, ZEND_STRL("PASSIVE"), AMQP_PASSIVE);
    zend_declare_class_constant_long(amqp_queue_flags_class_entry, ZEND_STRL("EXCLUSIVE"), AMQP_EXCLUSIVE);
    zend_declare_class_constant_long(amqp_queue_flags_class_entry, ZEND_STRL("AUTODELETE"), AMQP_AUTODELETE);

    amqp_exchange_flags_class_entry = php_amqp_register_flags_class("AMQP\\ExchangeFlags");
    zend_declare_class_constant_long(amqp_exchange_flags_class_entry, ZEND_STRL("DURABLE"), AMQP_DURABLE);
    zend_declare_class_constant_long(amqp_exchange_flags_class_entry, ZEND_STRL("PASSIVE"), AMQP_PASSIVE);
    zend_declare_class_constant_long(amqp_exchange_flags_class_entry, ZEND_STRL("AUTODELETE"), AMQP_AUTODELETE);
    zend_declare_class_constant_long(amqp_exchange_flags_class_entry, ZEND_STRL("INTERNAL"), AMQP_INTERNAL);

    amqp_consume_flags_class_entry = php_amqp_register_flags_class("AMQP\\ConsumeFlags");
    zend_declare_class_constant_long(amqp_consume_flags_class_entry, ZEND_STRL("JUST_CONSUME"), AMQP_JUST_CONSUME);
    zend_declare_class_constant_long(amqp_consume_flags_class_entry, ZEND_STRL("NOLOCAL"), AMQP_NOLOCAL);
    zend_declare_class_constant_long(amqp_consume_flags_class_entry, ZEND_STRL("AUTOACK"), AMQP_AUTOACK);
    zend_declare_class_constant_long(amqp_consume_flags_class_entry, ZEND_STRL("NB_CONSUME"), AMQP_NB_CONSUME);

    amqp_ack_flags_class_entry = php_amqp_register_flags_class("AMQP\\AckFlags");
    zend_declare_class_constant_long(amqp_ack_flags_class_entry, ZEND_STRL("MULTIPLE"), AMQP_MULTIPLE);
    zend_declare_class_constant_long(amqp_ack_flags_class_entry, ZEND_STRL("REQUEUE"), AMQP_REQUEUE);

    amqp_delete_flags_class_entry = php_amqp_register_flags_class("AMQP\\DeleteFlags");
    zend_declare_class_constant_long(amqp_delete_flags_class_entry, ZEND_STRL("IFEMPTY"), AMQP_IFEMPTY);
    zend_declare_class_constant_long(amqp_delete_flags_class_entry, ZEND_STRL("IFUNUSED"), AMQP_IFUNUSED);

    amqp_publish_flags_class_entry = php_amqp_register_flags_class("AMQP\\PublishFlags");
    zend_declare_class_constant_long(amqp_publish_flags_class_entry, ZEND_STRL("MANDATORY"), AMQP_MANDATORY);
    zend_declare_class_constant_long(amqp_publish_flags_class_entry, ZEND_STRL("IMMEDIATE"), AMQP_IMMEDIATE);

    return SUCCESS;
}
