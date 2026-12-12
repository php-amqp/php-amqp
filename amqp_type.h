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

#if HAVE_LIBRABBITMQ_NEW_LAYOUT
    #include <rabbitmq-c/amqp.h>
#else
    #include <amqp.h>
#endif
#include "php_amqp.h"

PHP_MINIT_FUNCTION(amqp_type);

amqp_bytes_t php_amqp_type_char_to_amqp_long(char const *cstr, size_t len);

amqp_table_t *php_amqp_type_convert_zval_to_amqp_table(zval *php_array, zval *channel, uint64_t generation);
/* Encodes an array or an AMQP\Values\HeaderTable, throws and returns NULL on failure */
amqp_table_t *php_amqp_type_zval_to_amqp_table(zval *value);
/* Copies a received table, rabbitmq-c releases its memory with the frame */
amqp_table_t *php_amqp_type_copy_amqp_table(const amqp_table_t *table);
void php_amqp_type_free_amqp_table(amqp_table_t *object);
