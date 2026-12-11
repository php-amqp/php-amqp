<?php

namespace AMQP;

/**
 * Authentication mechanism used when connecting, see ConnectionInfo::saslMethod()
 */
enum SaslMethod: int
{
    case Plain = 0;
    case External = 1;
}
