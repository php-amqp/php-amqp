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

extern zend_class_entry *amqp_flag_interface;
extern zend_class_entry *amqp_queue_flags_interface;
extern zend_class_entry *amqp_exchange_flags_interface;
extern zend_class_entry *amqp_consume_flags_interface;
extern zend_class_entry *amqp_get_flags_interface;
extern zend_class_entry *amqp_ack_flags_interface;
extern zend_class_entry *amqp_nack_flags_interface;
extern zend_class_entry *amqp_reject_flags_interface;
extern zend_class_entry *amqp_queue_delete_flags_interface;
extern zend_class_entry *amqp_exchange_delete_flags_interface;
extern zend_class_entry *amqp_publish_flags_interface;

/* Bitmask of AMQP_* flags of an object implementing AMQP\Flags\Flag */
zend_long php_amqp_flags_to_long(zend_object *flags);

/* The canonical flag object for a bitmask, false with a TypeError if no method accepts all of the flags */
bool php_amqp_flags_from_long(zval *return_value, zend_long mask);

void php_amqp_flags_request_shutdown(void);

PHP_MINIT_FUNCTION(amqp_flags);
