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

extern zend_class_entry *amqp_exchange_type_class_entry;
extern zend_class_entry *amqp_sasl_method_class_entry;
extern zend_class_entry *amqp_delivery_mode_class_entry;
extern zend_class_entry *amqp_queue_flags_class_entry;
extern zend_class_entry *amqp_exchange_flags_class_entry;
extern zend_class_entry *amqp_consume_flags_class_entry;
extern zend_class_entry *amqp_ack_flags_class_entry;
extern zend_class_entry *amqp_delete_flags_class_entry;
extern zend_class_entry *amqp_publish_flags_class_entry;

/* Accepts a backed case of the given enum or a plain value of its backing type, writes the plain value to result */
bool php_amqp_enum_or_long(zend_class_entry *enum_ce, zval *value, zend_long *result);

PHP_MINIT_FUNCTION(amqp_enums);
