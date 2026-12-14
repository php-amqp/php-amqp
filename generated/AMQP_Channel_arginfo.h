/* This is a generated file, edit stubs/AMQP/Channel.php instead.
 * Stub hash: d073c31a487ecb6d65f7db989063fd90939d7347 */

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_AMQP_Channel___construct, 0, 0, 1)
	ZEND_ARG_OBJ_TYPE_MASK(0, connection, AMQPConnection|AMQP\\Connection, 0, NULL)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Channel_commitTransaction, 0, 0, IS_VOID, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Channel_isConnected, 0, 0, _IS_BOOL, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQP_Channel_close arginfo_class_AMQP_Channel_commitTransaction

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Channel_getChannelId, 0, 0, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Channel_qos, 0, 2, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, size, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO(0, count, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, global, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

#define arginfo_class_AMQP_Channel_rollbackTransaction arginfo_class_AMQP_Channel_commitTransaction

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Channel_setPrefetchCount, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, count, IS_LONG, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQP_Channel_getPrefetchCount arginfo_class_AMQP_Channel_getChannelId

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Channel_setPrefetchSize, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, size, IS_LONG, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQP_Channel_getPrefetchSize arginfo_class_AMQP_Channel_getChannelId

#define arginfo_class_AMQP_Channel_setGlobalPrefetchCount arginfo_class_AMQP_Channel_setPrefetchCount

#define arginfo_class_AMQP_Channel_getGlobalPrefetchCount arginfo_class_AMQP_Channel_getChannelId

#define arginfo_class_AMQP_Channel_setGlobalPrefetchSize arginfo_class_AMQP_Channel_setPrefetchSize

#define arginfo_class_AMQP_Channel_getGlobalPrefetchSize arginfo_class_AMQP_Channel_getChannelId

#define arginfo_class_AMQP_Channel_startTransaction arginfo_class_AMQP_Channel_commitTransaction

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_TYPE_MASK_EX(arginfo_class_AMQP_Channel_getConnection, 0, 0, AMQPConnection|AMQP\\Connection, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Channel_basicRecover, 0, 0, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, requeue, _IS_BOOL, 0, "true")
ZEND_END_ARG_INFO()

#define arginfo_class_AMQP_Channel_confirmSelect arginfo_class_AMQP_Channel_commitTransaction

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Channel_setConfirmCallback, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, ackCallback, IS_CALLABLE, 1)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, nackCallback, IS_CALLABLE, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Channel_waitForConfirm, 0, 0, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, timeout, IS_DOUBLE, 0, "0.0")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Channel_setReturnCallback, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, returnCallback, IS_CALLABLE, 1)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQP_Channel_waitForBasicReturn arginfo_class_AMQP_Channel_waitForConfirm

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Channel_getConsumers, 0, 0, IS_ARRAY, 0)
ZEND_END_ARG_INFO()
