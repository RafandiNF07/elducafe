<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar saat sistem mengalami gangguan pada proses login (UC-01 E3 / SD-05).
 */
class LoginGangguanException extends RuntimeException {}
