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

extern zend_class_entry *amqp_connection_class_entry;

int php_amqp_connect(amqp_connection_object *amqp_connection, bool persistent, INTERNAL_FUNCTION_PARAMETERS);
int php_amqp_connect_with_params(
    amqp_connection_object *connection,
    amqp_connection_params *connection_params,
    bool persistent
);
void php_amqp_disconnect(amqp_connection_resource *resource);
void php_amqp_disconnect_force(amqp_connection_resource *resource);
void php_amqp_fail_connection(amqp_connection_resource *resource);
void amqp_connection_free(zend_object *object);

/* AMQPConnection or AMQP\Connection, both are backed by amqp_connection_object */
bool php_amqp_is_connection(zval *object);


PHP_MINIT_FUNCTION(amqp_connection);
