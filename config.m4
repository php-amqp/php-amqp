dnl config.m4 for extension amqp

PHP_ARG_WITH(amqp, for amqp support,
[	--with-amqp						 Include amqp support])

PHP_ARG_WITH(librabbitmq-dir,	for amqp,
[	--with-librabbitmq-dir[=DIR]	 Set the path to librabbitmq install prefix.], yes)

dnl Set test wrapper binary to ignore any local ini settings

if test "$PHP_AMQP" != "no"; then
	AC_MSG_CHECKING([for supported PHP versions])        
	PHP_REF_FOUND_VERSION=$PHP_VERSION
        PHP_REF_FOUND_VERNUM=$PHP_VERSION_ID
        if test -z "$PHP_REF_FOUND_VERNUM"; then
                if test -z "$PHP_CONFIG"; then
                        AC_MSG_ERROR([php-config not found])
                fi
                PHP_REF_FOUND_VERSION=`${PHP_CONFIG} --version`
                PHP_REF_FOUND_VERNUM=`${PHP_CONFIG} --vernum`
        fi

	if test "$PHP_REF_FOUND_VERNUM" -lt "80300"; then
		AC_MSG_ERROR([PHP version not supported, >= 8.3 required, but $PHP_REF_FOUND_VERSION found])
	else
		AC_MSG_RESULT([supported ($PHP_REF_FOUND_VERSION)])
	fi

	AC_MSG_RESULT($PHP_AMQP)

	dnl # --with-amqp -> check with-path

	NEW_LAYOUT=rabbitmq-c/framing.h
	OLD_LAYOUT=amqp_framing.h
	AC_PATH_PROG(PKG_CONFIG, pkg-config, no)

	HAVE_LIBRABBITMQ_NEW_LAYOUT=0

	if test "$PHP_LIBRABBITMQ_DIR" = "yes" -a -x $PKG_CONFIG; then
		AC_MSG_CHECKING([for amqp using pkg-config])

		if ! $PKG_CONFIG --exists librabbitmq ; then
			AC_MSG_ERROR([librabbitmq not found])
		fi

		LIBRABBITMQ_VERSION=`$PKG_CONFIG librabbitmq --modversion`
		AC_MSG_RESULT([found version $LIBRABBITMQ_VERSION])

		if ! $PKG_CONFIG librabbitmq --atleast-version 0.8.0 ; then
			AC_MSG_ERROR([librabbitmq must be version 0.8.0 or greater])
		fi

		if ! $PKG_CONFIG librabbitmq --atleast-version 0.10.0 ; then
            AC_MSG_WARN([librabbitmq 0.10.0 or greater recommended, current version is $LIBRABBITMQ_VERSION])
        fi

		if test -r `$PKG_CONFIG librabbitmq --variable=includedir`/$NEW_LAYOUT; then
		    HAVE_LIBRABBITMQ_NEW_LAYOUT=1
		fi

		PHP_AMQP_LIBS=`$PKG_CONFIG librabbitmq --libs`
		PHP_AMQP_INCS=`$PKG_CONFIG librabbitmq --cflags`

	    PHP_EVAL_LIBLINE($PHP_AMQP_LIBS, AMQP_SHARED_LIBADD)
	    PHP_EVAL_INCLINE($PHP_AMQP_INCS)

	else
		AC_MSG_CHECKING([for amqp files in default path])
		if test "$PHP_LIBRABBITMQ_DIR" != "no" && test "$PHP_LIBRABBITMQ_DIR" != "yes"; then
			for i in $PHP_LIBRABBITMQ_DIR; do
			    if test -r $i/include/$NEW_LAYOUT; then
                    AMQP_DIR=$i
                    HAVE_LIBRABBITMQ_NEW_LAYOUT=1
                    AC_MSG_RESULT(found in $i)
                    break
                fi
				if test -r $i/include/$OLD_LAYOUT; then
					AMQP_DIR=$i
					AC_MSG_RESULT(found in $i)
					break
				fi
			done
		else
			for i in $PHP_AMQP /usr/local /usr ; do
			    if test -r $i/include/$NEW_LAYOUT; then
                    AMQP_DIR=$i
                    HAVE_LIBRABBITMQ_NEW_LAYOUT=1
                    AC_MSG_RESULT(found in $i)
                    break
                fi
				if test -r $i/include/$OLD_LAYOUT; then
					AMQP_DIR=$i
					AC_MSG_RESULT(found in $i)
					break
				fi
			done
		fi

		if test -z "$AMQP_DIR"; then
			AC_MSG_RESULT([not found])
			AC_MSG_ERROR([Please reinstall the librabbitmq distribution itself or (re)install librabbitmq development package if it available in your system])
		fi

		dnl # --with-amqp -> add include path
		PHP_ADD_INCLUDE($AMQP_DIR/include)

		AS_IF([test "$HAVE_LIBRABBITMQ_NEW_LAYOUT" = 1],
			[amqp_header=rabbitmq-c/amqp.h], [amqp_header=amqp.h])
		saved_CPPFLAGS=$CPPFLAGS
		CPPFLAGS="-I$AMQP_DIR/include $CPPFLAGS"
		AC_MSG_CHECKING([for librabbitmq headers version 0.8.0 or greater])
		AC_COMPILE_IFELSE([AC_LANG_PROGRAM([[
			#include <$amqp_header>
			#if AMQP_VERSION < AMQP_VERSION_CODE(0, 8, 0, 0)
			#error librabbitmq is too old
			#endif
		]], [])], [AC_MSG_RESULT([yes])], [AC_MSG_ERROR([librabbitmq headers version 0.8.0 or greater required])])
		AC_COMPILE_IFELSE([AC_LANG_PROGRAM([[
			#include <$amqp_header>
			#if AMQP_VERSION < AMQP_VERSION_CODE(0, 10, 0, 0)
			#error librabbitmq predates 0.10.0
			#endif
		]], [])], [], [AC_MSG_WARN([librabbitmq 0.10.0 or greater recommended])])
		CPPFLAGS=$saved_CPPFLAGS

		PHP_CHECK_LIBRARY([rabbitmq], [amqp_new_connection], [],
			[AC_MSG_ERROR([cannot link librabbitmq from $AMQP_DIR/$PHP_LIBDIR])],
			[-L$AMQP_DIR/$PHP_LIBDIR])
		PHP_ADD_LIBRARY_WITH_PATH([rabbitmq], [$AMQP_DIR/$PHP_LIBDIR], [AMQP_SHARED_LIBADD])
	fi

	AC_MSG_CHECKING([for new librabbitmq layout])
    AC_MSG_RESULT([${HAVE_LIBRABBITMQ_NEW_LAYOUT}])
    AC_DEFINE_UNQUOTED(HAVE_LIBRABBITMQ_NEW_LAYOUT, ${HAVE_LIBRABBITMQ_NEW_LAYOUT}, ["Librabbitmq new layout"])

	AC_CHECK_FUNC([pthread_sigmask], [], [
		PHP_CHECK_LIBRARY([pthread], [pthread_sigmask], [PHP_ADD_LIBRARY([pthread],, [AMQP_SHARED_LIBADD])])
	])

	PHP_SUBST(AMQP_SHARED_LIBADD)

	AMQP_SOURCES="amqp.c amqp_envelope_exception.c amqp_type.c amqp_exchange.c amqp_queue.c amqp_connection.c amqp_connection_io.c amqp_connection_info.c amqp_connection_pool.c amqp_enums.c amqp_flags.c amqp_deprecated_aliases.c amqp_serialization.c amqp_connection_resource.c amqp_channel.c amqp_envelope.c amqp_basic_properties.c amqp_methods_handling.c amqp_value.c amqp_timestamp.c amqp_decimal.c amqp_header_table.c"

	PHP_NEW_EXTENSION(amqp, $AMQP_SOURCES, $ext_shared)
fi
