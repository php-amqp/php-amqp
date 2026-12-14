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
#ifndef PHP_AMQP_CONNECTION_INFO_H
#define PHP_AMQP_CONNECTION_INFO_H

#include "php.h"
#include "amqp_connection_resource.h"

extern zend_class_entry *amqp_connection_info_class_entry;

/* Property slots of AMQP\ConnectionInfo, in declaration order */
typedef enum {
    PHP_AMQP_INFO_HOST,
    PHP_AMQP_INFO_PORT,
    PHP_AMQP_INFO_VHOST,
    PHP_AMQP_INFO_LOGIN,
    PHP_AMQP_INFO_PASSWORD,
    PHP_AMQP_INFO_CONNECT_TIMEOUT,
    PHP_AMQP_INFO_READ_TIMEOUT,
    PHP_AMQP_INFO_WRITE_TIMEOUT,
    PHP_AMQP_INFO_RPC_TIMEOUT,
    PHP_AMQP_INFO_HEARTBEAT_INTERVAL,
    PHP_AMQP_INFO_MAXIMUM_FRAME_SIZE,
    PHP_AMQP_INFO_MAXIMUM_CHANNEL_COUNT,
    PHP_AMQP_INFO_CONNECTION_NAME,
    PHP_AMQP_INFO_SASL_METHOD,
    PHP_AMQP_INFO_TLS_CA_CERTIFICATE,
    PHP_AMQP_INFO_TLS_DEFAULT_CA_CERTIFICATES,
    PHP_AMQP_INFO_TLS_CLIENT_CERTIFICATE,
    PHP_AMQP_INFO_TLS_CLIENT_CERTIFICATE_KEY,
    PHP_AMQP_INFO_TLS_VERIFICATION,
    PHP_AMQP_INFO_PERSISTENT,
    PHP_AMQP_INFO_FIELD_COUNT
} php_amqp_connection_info_field;

#define PHP_AMQP_CONNECTION_INFO_PROP(obj, field) OBJ_PROP_NUM((obj), (field))

/* Fills params with pointers into info, valid as long as info is alive */
void php_amqp_connection_info_to_params(zend_object *info, amqp_connection_params *params);

/* Identifies equal connection infos, used by AMQP\ConnectionPool to share connections */
zend_string *php_amqp_connection_info_key(zend_object *info);

/* Copy of info with one field replaced, value must already be valid */
void php_amqp_connection_info_with(zend_object *info, php_amqp_connection_info_field field, zval *value, zval *result);

void php_amqp_mark_parameter_sensitive(zend_class_entry *ce, const char *method, uint32_t offset);

PHP_MINIT_FUNCTION(amqp_connection_info);

#endif
