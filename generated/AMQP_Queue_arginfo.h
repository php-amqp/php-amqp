/* This is a generated file, edit stubs/AMQP/Queue.php instead.
 * Stub hash: 24c01ab8fbba100c1e4c46163acd3f9b1b033144 */

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_AMQP_Queue___construct, 0, 0, 1)
	ZEND_ARG_OBJ_INFO(0, channel, AMQP\\Channel, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Queue_ack, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, deliveryTag, IS_LONG, 0)
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, flags, AMQP\\Flags\\AckFlags, 0, "AMQP\\Flags\\None::Flag")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Queue_bind, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, exchangeName, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, routingKey, IS_STRING, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, arguments, IS_ARRAY, 0, "[]")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Queue_cancel, 0, 0, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, consumerTag, IS_STRING, 0, "\"\"")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Queue_consume, 0, 0, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, callback, IS_CALLABLE, 1, "null")
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, flags, AMQP\\Flags\\ConsumeFlags, 0, "AMQP\\Flags\\None::Flag")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, consumerTag, IS_STRING, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Queue_declareQueue, 0, 0, IS_LONG, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQP_Queue_declare arginfo_class_AMQP_Queue_declareQueue

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Queue_delete, 0, 0, IS_LONG, 0)
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, flags, AMQP\\Flags\\QueueDeleteFlags, 0, "AMQP\\Flags\\None::Flag")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_Queue_get, 0, 0, AMQP\\Envelope, 1)
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, flags, AMQP\\Flags\\GetFlags, 0, "AMQP\\Flags\\None::Flag")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_Queue_getFlags, 0, 0, AMQP\\Flags\\QueueFlags, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Queue_getName, 0, 0, IS_STRING, 1)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Queue_nack, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, deliveryTag, IS_LONG, 0)
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, flags, AMQP\\Flags\\\116ackFlags, 0, "AMQP\\Flags\\None::Flag")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Queue_reject, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, deliveryTag, IS_LONG, 0)
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, flags, AMQP\\Flags\\RejectFlags, 0, "AMQP\\Flags\\None::Flag")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Queue_recover, 0, 0, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, requeue, _IS_BOOL, 0, "true")
ZEND_END_ARG_INFO()

#define arginfo_class_AMQP_Queue_purge arginfo_class_AMQP_Queue_declareQueue

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_AMQP_Queue_getArgument, 0, 0, 1)
	ZEND_ARG_TYPE_INFO(0, argumentName, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Queue_setArgument, 0, 2, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, argumentName, IS_STRING, 0)
	ZEND_ARG_INFO(0, argumentValue)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Queue_removeArgument, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, argumentName, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Queue_setArguments, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, arguments, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Queue_getArguments, 0, 0, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Queue_hasArgument, 0, 1, _IS_BOOL, 0)
	ZEND_ARG_TYPE_INFO(0, argumentName, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Queue_setFlags, 0, 0, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, flags, AMQP\\Flags\\QueueFlags, 0, "AMQP\\Flags\\None::Flag")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Queue_setName, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, name, IS_STRING, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQP_Queue_unbind arginfo_class_AMQP_Queue_bind

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_Queue_getChannel, 0, 0, AMQP\\Channel, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_TYPE_MASK_EX(arginfo_class_AMQP_Queue_getConnection, 0, 0, AMQPConnection|AMQP\\Connection, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQP_Queue_getConsumerTag arginfo_class_AMQP_Queue_getName
