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

#if HAVE_LIBRABBITMQ_NEW_LAYOUT
    #include <rabbitmq-c/amqp.h>
#else
    #include <amqp.h>
#endif

extern zend_class_entry *amqp_header_table_class_entry;

/* Creates an AMQP\Values\HeaderTable keeping the AMQP types and exact values of a received table */
bool php_amqp_header_table_from_amqp(amqp_table_t *table, zval *result, zend_ulong depth);

/* Creates an AMQP\Values\HeaderTable from PHP values, inferring the field types like publishing an array does */
bool php_amqp_header_table_from_array(zval *array, zval *result, zend_ulong depth);

/* The fields of an AMQP\Values\HeaderTable, throws and returns NULL if they are not initialized */
zval *php_amqp_header_table_fields(zend_object *table);

/* The field kind of the value classes declared here, e.g. AMQP_FIELD_KIND_I8 for AMQP\Values\Int8, 0 for others */
char php_amqp_field_value_kind(zend_class_entry *ce);

/* Writes the field of an object of a class php_amqp_field_value_kind() knows, except AMQP\Values\FieldArray. Throws
 * and returns false if it is not initialized or its value does not fit. The bytes of a string point into the object */
bool php_amqp_field_value_scalar_to_amqp(zend_object *object, char kind, amqp_field_value_t *field);

/* The values of an AMQP\Values\FieldArray, throws and returns NULL if they are not initialized */
zval *php_amqp_field_array_values(zend_object *array);

PHP_MINIT_FUNCTION(amqp_header_table);
