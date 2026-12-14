/* This is a generated file, edit stubs/AMQPConnection.php instead.
 * Stub hash: 2d95d8d88e26808c52adafddff16fff924ee949f */

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_AMQPConnection___construct, 0, 0, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, credentials, IS_ARRAY, 0, "[]")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQPConnection_isConnected, 0, 0, _IS_BOOL, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQPConnection_isPersistent arginfo_class_AMQPConnection_isConnected

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQPConnection_connect, 0, 0, IS_VOID, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQPConnection_disconnect arginfo_class_AMQPConnection_connect

#define arginfo_class_AMQPConnection_reconnect arginfo_class_AMQPConnection_connect

#define arginfo_class_AMQPConnection_pconnect arginfo_class_AMQPConnection_connect

#define arginfo_class_AMQPConnection_pdisconnect arginfo_class_AMQPConnection_connect

#define arginfo_class_AMQPConnection_preconnect arginfo_class_AMQPConnection_connect

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQPConnection_getHost, 0, 0, IS_STRING, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQPConnection_getLogin arginfo_class_AMQPConnection_getHost

#define arginfo_class_AMQPConnection_getPassword arginfo_class_AMQPConnection_getHost

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQPConnection_getPort, 0, 0, IS_LONG, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQPConnection_getVhost arginfo_class_AMQPConnection_getHost

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQPConnection_setHost, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, host, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQPConnection_setLogin, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, login, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQPConnection_setPassword, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, password, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQPConnection_setPort, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, port, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQPConnection_setVhost, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, vhost, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQPConnection_setTimeout, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, timeout, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQPConnection_getTimeout, 0, 0, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQPConnection_setReadTimeout arginfo_class_AMQPConnection_setTimeout

#define arginfo_class_AMQPConnection_getReadTimeout arginfo_class_AMQPConnection_getTimeout

#define arginfo_class_AMQPConnection_setWriteTimeout arginfo_class_AMQPConnection_setTimeout

#define arginfo_class_AMQPConnection_getWriteTimeout arginfo_class_AMQPConnection_getTimeout

#define arginfo_class_AMQPConnection_getConnectTimeout arginfo_class_AMQPConnection_getTimeout

#define arginfo_class_AMQPConnection_setRpcTimeout arginfo_class_AMQPConnection_setTimeout

#define arginfo_class_AMQPConnection_getRpcTimeout arginfo_class_AMQPConnection_getTimeout

#define arginfo_class_AMQPConnection_getUsedChannels arginfo_class_AMQPConnection_getPort

#define arginfo_class_AMQPConnection_getMaxChannels arginfo_class_AMQPConnection_getPort

#define arginfo_class_AMQPConnection_getMaxFrameSize arginfo_class_AMQPConnection_getPort

#define arginfo_class_AMQPConnection_getHeartbeatInterval arginfo_class_AMQPConnection_getPort

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQPConnection_getCACert, 0, 0, IS_STRING, 1)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQPConnection_setCACert, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, cacert, IS_STRING, 1)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQPConnection_getCert arginfo_class_AMQPConnection_getCACert

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQPConnection_setCert, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, cert, IS_STRING, 1)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQPConnection_getKey arginfo_class_AMQPConnection_getCACert

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQPConnection_setKey, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, key, IS_STRING, 1)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQPConnection_getVerify arginfo_class_AMQPConnection_isConnected

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQPConnection_setVerify, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, verify, _IS_BOOL, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQPConnection_isDefaultCaEnabled arginfo_class_AMQPConnection_isConnected

#define arginfo_class_AMQPConnection_enableDefaultCa arginfo_class_AMQPConnection_connect

#define arginfo_class_AMQPConnection_disableDefaultCa arginfo_class_AMQPConnection_connect

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQPConnection_setSaslMethod, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, saslMethod, IS_LONG, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQPConnection_getSaslMethod arginfo_class_AMQPConnection_getPort

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQPConnection_setConnectionName, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, connectionName, IS_STRING, 1)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQPConnection_getConnectionName arginfo_class_AMQPConnection_getCACert

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQPConnection_io, 0, 0, AMQP\\ConnectionIO, 0)
ZEND_END_ARG_INFO()
