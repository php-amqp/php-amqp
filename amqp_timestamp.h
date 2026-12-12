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

extern zend_class_entry *amqp_timestamp_class_entry;

/* Creates an AMQP\Values\Timestamp holding the exact wire value */
void php_amqp_timestamp_init(zval *result, uint64_t timestamp);

/* Reads the exact wire value of an AMQP\Values\Timestamp, throws and returns false if it is not initialized */
bool php_amqp_timestamp_get(zend_object *object, uint64_t *timestamp);

PHP_MINIT_FUNCTION(amqp_timestamp);
