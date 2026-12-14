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

#include "php.h"
#include "php_amqp.h"

extern zend_class_entry *amqp_basic_properties_class_entry;

typedef struct _amqp_basic_properties_object {
    /* The headers with their AMQP types, the source of getHeaders() and getHeaderTable(). NULL without headers */
    amqp_table_t *header_table;
    zend_object zo;
} amqp_basic_properties_object;

void php_amqp_basic_properties_extract(amqp_basic_properties_t *props, zval *obj);
void php_amqp_basic_properties_to_zval(amqp_basic_properties_t *props, zval *obj);
void php_amqp_basic_properties_set_defaults(zval *obj);

/* Converts the header table to the PHP array getHeaders() returns */
void php_amqp_basic_properties_headers(zend_object *obj, zval *result);

bool php_amqp_basic_properties_has_header(zend_object *obj, const char *name, size_t name_len);

/* Converts the value of a header field like getHeaders() does, leaves result undefined if there is no such field */
void php_amqp_basic_properties_get_header(zend_object *obj, const char *name, size_t name_len, zval *result);

PHP_MINIT_FUNCTION(amqp_basic_properties);
