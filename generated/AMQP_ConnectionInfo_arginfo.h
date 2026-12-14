/* This is a generated file, edit stubs/AMQP/ConnectionInfo.php instead.
 * Stub hash: 163a2f2d638a05dc2888dfcb96ee6ad56491817e */

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_AMQP_ConnectionInfo___construct, 0, 0, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_create, 0, 0, self, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, parameters, IS_ARRAY, 0, "[]")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_parse, 0, 1, self, 0)
	ZEND_ARG_TYPE_INFO(0, connectionString, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_host, 0, 1, self, 0)
	ZEND_ARG_TYPE_INFO(0, host, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_port, 0, 1, self, 0)
	ZEND_ARG_TYPE_INFO(0, port, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_vhost, 0, 1, self, 0)
	ZEND_ARG_TYPE_INFO(0, vhost, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_login, 0, 1, self, 0)
	ZEND_ARG_TYPE_INFO(0, login, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_password, 0, 1, self, 0)
	ZEND_ARG_TYPE_INFO(0, password, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_connectTimeout, 0, 1, self, 0)
	ZEND_ARG_TYPE_INFO(0, connectTimeout, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_readTimeout, 0, 1, self, 0)
	ZEND_ARG_TYPE_INFO(0, readTimeout, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_writeTimeout, 0, 1, self, 0)
	ZEND_ARG_TYPE_INFO(0, writeTimeout, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_rpcTimeout, 0, 1, self, 0)
	ZEND_ARG_TYPE_INFO(0, rpcTimeout, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_heartbeatInterval, 0, 1, self, 0)
	ZEND_ARG_TYPE_INFO(0, heartbeatInterval, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_maximumFrameSize, 0, 1, self, 0)
	ZEND_ARG_TYPE_INFO(0, maximumFrameSize, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_maximumChannelCount, 0, 1, self, 0)
	ZEND_ARG_TYPE_INFO(0, maximumChannelCount, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_connectionName, 0, 1, self, 0)
	ZEND_ARG_TYPE_INFO(0, connectionName, IS_STRING, 1)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_saslMethod, 0, 1, self, 0)
	ZEND_ARG_OBJ_INFO(0, saslMethod, AMQP\\SaslMethod, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_tlsCaCertificate, 0, 1, self, 0)
	ZEND_ARG_TYPE_INFO(0, tlsCaCertificate, IS_STRING, 1)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_tlsDefaultCaCertificates, 0, 1, self, 0)
	ZEND_ARG_TYPE_INFO(0, tlsDefaultCaCertificates, _IS_BOOL, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_tlsClientCertificate, 0, 1, self, 0)
	ZEND_ARG_TYPE_INFO(0, tlsClientCertificate, IS_STRING, 1)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_tlsClientCertificateKey, 0, 1, self, 0)
	ZEND_ARG_TYPE_INFO(0, tlsClientCertificateKey, IS_STRING, 1)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_tlsVerification, 0, 1, self, 0)
	ZEND_ARG_TYPE_INFO(0, tlsVerification, _IS_BOOL, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionInfo_persistent, 0, 1, self, 0)
	ZEND_ARG_TYPE_INFO(0, persistent, _IS_BOOL, 0)
ZEND_END_ARG_INFO()
