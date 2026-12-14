/* This is a generated file, edit stubs/AMQP/Connection.php instead.
 * Stub hash: 7cb63afd1601bf3bf59d40d77a7d0eab66aa50d0 */

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_AMQP_Connection___construct, 0, 0, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_Connection_getConnectionInfo, 0, 0, AMQP\\ConnectionInfo, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Connection_isConnected, 0, 0, _IS_BOOL, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Connection_adjustReadTimeout, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, timeout, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQP_Connection_adjustWriteTimeout arginfo_class_AMQP_Connection_adjustReadTimeout

#define arginfo_class_AMQP_Connection_adjustRpcTimeout arginfo_class_AMQP_Connection_adjustReadTimeout

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Connection_getUsedChannels, 0, 0, IS_LONG, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQP_Connection_getMaxChannels arginfo_class_AMQP_Connection_getUsedChannels

#define arginfo_class_AMQP_Connection_getMaxFrameSize arginfo_class_AMQP_Connection_getUsedChannels

#define arginfo_class_AMQP_Connection_getHeartbeatInterval arginfo_class_AMQP_Connection_getUsedChannels

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_Connection_io, 0, 0, AMQP\\ConnectionIO, 0)
ZEND_END_ARG_INFO()
