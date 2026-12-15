<?php

namespace GeneralPurposeIO\Contracts\I2C;

/** i2c-dev's cap on one message: a longer write() is cut short, a longer I2C_RDWR message refused. Every adapter holds the same cap. */
enum I2CMessageLimit: int
{
    case BYTES = 8192;
}
