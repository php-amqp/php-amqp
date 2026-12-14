/* This is a generated file, edit stubs/AMQP/ConnectionPool.php instead.
 * Stub hash: 398ab3529d6a45582a28358440cd9970f33f7643 */

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_AMQP_ConnectionPool___construct, 0, 0, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_ConnectionPool_connect, 0, 1, AMQP\\Connection, 0)
	ZEND_ARG_OBJ_INFO(0, connectionInfo, AMQP\\ConnectionInfo, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_ConnectionPool_disconnect, 0, 1, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO(0, connection, AMQP\\Connection, 0)
ZEND_END_ARG_INFO()

static ZEND_METHOD(AMQP_ConnectionPool, __construct);
static ZEND_METHOD(AMQP_ConnectionPool, connect);
static ZEND_METHOD(AMQP_ConnectionPool, disconnect);

static const zend_function_entry class_AMQP_ConnectionPool_methods[] = {
	ZEND_ME(AMQP_ConnectionPool, __construct, arginfo_class_AMQP_ConnectionPool___construct, ZEND_ACC_PUBLIC)
	ZEND_ME(AMQP_ConnectionPool, connect, arginfo_class_AMQP_ConnectionPool_connect, ZEND_ACC_PUBLIC)
	ZEND_ME(AMQP_ConnectionPool, disconnect, arginfo_class_AMQP_ConnectionPool_disconnect, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static zend_class_entry *register_class_AMQP_ConnectionPool(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "AMQP", "ConnectionPool", class_AMQP_ConnectionPool_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL;
#endif

	return class_entry;
}
