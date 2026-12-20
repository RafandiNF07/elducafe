<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar saat transaksi yang dicari tidak terdaftar (UC-04 E1 / SD-22).
 */
class TransaksiTidakDitemukanException extends RuntimeException {}
